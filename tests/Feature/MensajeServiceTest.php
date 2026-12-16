<?php

namespace Tests\Feature;

use App\Contracts\MensajeRepositorio;
use App\Contracts\Mensajeria;
use App\Events\MensajeNuevo;
use App\Exceptions\Mensajes\BaseDeDatosNoDisponible;
use App\Exceptions\Mensajes\ClientMessageIdEnUso;
use App\Exceptions\TiempoReal\ConversacionNoEncontrada;
use App\Exceptions\TiempoReal\NoEsParticipante;
use App\Models\Conversacion;
use App\Models\Mensaje;
use App\Models\Participante;
use App\Models\User;
use App\Repositories\MensajeRepositorioEloquent;
use Illuminate\Broadcasting\BroadcastException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
use PDOException;
use Tests\Support\FalloSimulado;
use Tests\TestCase;

class MensajeServiceTest extends TestCase
{
    use RefreshDatabase;

    private User $ana;

    private User $beto;

    private User $carla;

    private Conversacion $grupo;

    protected function setUp(): void
    {
        parent::setUp();

        $this->ana = User::factory()->create();
        $this->beto = User::factory()->create();
        $this->carla = User::factory()->create();
        $this->grupo = Conversacion::factory()->grupo($this->ana, $this->beto, $this->carla)->create();
    }

    private function servicio(): Mensajeria
    {
        return $this->app->make(Mensajeria::class);
    }

    private function enviar(User $emisor, string $contenido = 'Hola', ?string $clientId = null, ?int $conversacionId = null): array
    {
        return $this->servicio()->enviar($emisor, $conversacionId ?? $this->grupo->id, $clientId ?? (string) Str::uuid(), $contenido);
    }

    private function participante(User $usuario): Participante
    {
        return Participante::where(['conversacion_id' => $this->grupo->id, 'user_id' => $usuario->id])->sole();
    }

    public function test_asigna_seq_consecutivos_y_actualiza_la_conversacion(): void
    {
        $primero = $this->enviar($this->ana, 'Hola')['mensaje'];
        $segundo = $this->enviar($this->beto, '¿Qué tal?')['mensaje'];

        $this->assertSame([1, 2], [$primero->seq, $segundo->seq]);

        $this->grupo->refresh();
        $this->assertSame(2, $this->grupo->ultimo_seq);
        $this->assertSame($segundo->id, $this->grupo->ultimo_mensaje_id);
        $this->assertNotNull($this->grupo->ultimo_mensaje_en);
    }

    public function test_muchos_envios_quedan_en_orden_y_sin_huecos(): void
    {
        $emisores = [$this->ana, $this->beto, $this->carla];

        foreach (range(1, 30) as $i) {
            $this->enviar($emisores[$i % 3], "Mensaje {$i}");
        }

        $this->assertSame(range(1, 30), Mensaje::orderBy('id')->pluck('seq')->all());
        $this->assertSame(30, $this->grupo->refresh()->ultimo_seq);
    }

    public function test_el_seq_se_asigna_con_la_conversacion_bloqueada(): void
    {
        $consultas = [];
        DB::listen(function ($consulta) use (&$consultas) {
            $consultas[] = $consulta->sql;
        });

        $this->enviar($this->ana);

        $bloqueo = collect($consultas)->first(fn (string $sql) => str_contains($sql, 'for update'));
        $this->assertNotNull($bloqueo, 'Debió usar SELECT ... FOR UPDATE');
        $this->assertStringContainsString('"conversaciones"', $bloqueo);
    }

    public function test_suma_no_leidos_a_los_demas_y_el_emisor_queda_al_dia(): void
    {
        $this->enviar($this->ana);
        $this->enviar($this->ana);

        $this->assertSame(2, $this->participante($this->beto)->no_leidos);
        $this->assertSame(2, $this->participante($this->carla)->no_leidos);

        $ana = $this->participante($this->ana);
        $this->assertSame(0, $ana->no_leidos);
        $this->assertSame(2, $ana->leido_hasta_seq);
        $this->assertSame(2, $ana->entregado_hasta_seq);
    }

    public function test_quien_salio_del_grupo_no_suma_no_leidos(): void
    {
        $this->participante($this->carla)->update(['salio_en' => now()]);

        $this->enviar($this->ana);

        $this->assertSame(0, $this->participante($this->carla)->no_leidos);
    }

    public function test_reintentar_con_el_mismo_client_message_id_no_duplica(): void
    {
        $id = (string) Str::uuid();

        $primero = $this->enviar($this->ana, 'Hola', $id);
        $repetido = $this->enviar($this->ana, 'Hola', $id);

        $this->assertTrue($primero['nuevo']);
        $this->assertFalse($repetido['nuevo']);
        $this->assertTrue($primero['mensaje']->is($repetido['mensaje']));
        $this->assertSame(1, Mensaje::count());
        $this->assertSame(1, $this->participante($this->beto)->no_leidos);
    }

    public function test_dos_reintentos_a_la_vez_devuelven_el_mismo_mensaje(): void
    {
        $id = (string) Str::uuid();
        $primero = $this->enviar($this->ana, 'Hola', $id)['mensaje'];

        // El segundo reintento consultó antes de que el primero hiciera commit: no lo vio, intenta
        // insertar y choca con el índice único (emisor_id, client_message_id)
        $this->app->bind(MensajeRepositorio::class, fn () => new class extends MensajeRepositorioEloquent
        {
            private bool $primeraConsulta = true;

            public function porClientMessageId(int $emisorId, string $clientMessageId): ?Mensaje
            {
                if ($this->primeraConsulta) {
                    $this->primeraConsulta = false;

                    return null;
                }

                return parent::porClientMessageId($emisorId, $clientMessageId);
            }
        });

        $resultado = $this->enviar($this->ana, 'Hola', $id);

        $this->assertFalse($resultado['nuevo']);
        $this->assertTrue($primero->is($resultado['mensaje']));
        $this->assertSame(1, Mensaje::count());
        $this->assertSame(1, $this->grupo->refresh()->ultimo_seq);
    }

    public function test_si_reverb_falla_el_mensaje_igual_queda_guardado(): void
    {
        Event::listen(MensajeNuevo::class, function () {
            throw new BroadcastException('Reverb no responde');
        });

        $resultado = $this->enviar($this->ana);

        $this->assertTrue($resultado['nuevo']);
        $this->assertSame(1, Mensaje::count());
    }

    public function test_el_mismo_client_message_id_de_otro_usuario_es_otro_mensaje(): void
    {
        $id = (string) Str::uuid();

        $this->enviar($this->ana, 'Hola', $id);
        $this->enviar($this->beto, 'Hola', $id);

        $this->assertSame(2, Mensaje::count());
    }

    public function test_un_client_message_id_usado_en_otra_conversacion_da_409(): void
    {
        $id = (string) Str::uuid();
        $otro = Conversacion::factory()->individual($this->ana, $this->beto)->create();

        $this->enviar($this->ana, 'Hola', $id);

        $this->expectException(ClientMessageIdEnUso::class);
        $this->enviar($this->ana, 'Hola', $id, $otro->id);
    }

    public function test_conversacion_inexistente(): void
    {
        $this->expectException(ConversacionNoEncontrada::class);
        $this->enviar($this->ana, conversacionId: 999999);
    }

    public function test_quien_no_participa_no_puede_enviar(): void
    {
        try {
            $this->enviar(User::factory()->create());
            $this->fail('Debió rechazar el envío.');
        } catch (NoEsParticipante) {
            $this->assertSame(0, Mensaje::count());
            $this->assertSame(0, $this->grupo->refresh()->ultimo_seq);
        }
    }

    public function test_si_falla_a_la_mitad_no_queda_nada_guardado(): void
    {
        // El mensaje se inserta, pero falla la actualización de la conversación: se revierte la transacción completa
        $this->app->bind(MensajeRepositorio::class, fn () => new class extends MensajeRepositorioEloquent
        {
            public function registrarComoUltimo(Mensaje $mensaje): void
            {
                throw new FalloSimulado('Fallo simulado');
            }
        });

        try {
            $this->enviar($this->ana);
            $this->fail('Debió propagar el fallo.');
        } catch (FalloSimulado $e) {
            $this->assertSame('Fallo simulado', $e->getMessage());
        }

        $this->assertSame(0, Mensaje::count());
        $this->assertSame(0, $this->grupo->refresh()->ultimo_seq);
        $this->assertSame(0, $this->participante($this->beto)->no_leidos);
    }

    public function test_si_la_base_no_responde_lanza_503_sin_guardar(): void
    {
        $this->app->bind(MensajeRepositorio::class, fn () => new class extends MensajeRepositorioEloquent
        {
            public function bloquearConversacion(int $conversacionId): ?int
            {
                $pdo = new PDOException('SQLSTATE[08006] could not connect to server: Connection refused');
                $pdo->errorInfo = ['08006', 7, 'could not connect to server'];

                throw new QueryException('pgsql', 'select ...', [], $pdo);
            }
        });

        $this->expectException(BaseDeDatosNoDisponible::class);
        $this->enviar($this->ana);
    }

    public function test_otros_errores_de_la_base_no_se_disfrazan_de_503(): void
    {
        $this->app->bind(MensajeRepositorio::class, fn () => new class extends MensajeRepositorioEloquent
        {
            public function bloquearConversacion(int $conversacionId): ?int
            {
                $pdo = new PDOException('SQLSTATE[42P01] relation does not exist');
                $pdo->errorInfo = ['42P01', 7, 'relation does not exist'];

                throw new QueryException('pgsql', 'select ...', [], $pdo);
            }
        });

        $this->expectException(QueryException::class);
        $this->enviar($this->ana);
    }
}
