<?php

namespace Tests\Feature;

use App\Contracts\EmisorTokens;
use App\Contracts\MensajeRepositorio;
use App\Events\MensajeNuevo;
use App\Models\Conversacion;
use App\Models\Mensaje;
use App\Models\User;
use App\Repositories\MensajeRepositorioEloquent;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
use PDOException;
use Tests\TestCase;

class EnvioMensajesTest extends TestCase
{
    use RefreshDatabase;

    private User $ana;

    private User $beto;

    private Conversacion $chat;

    protected function setUp(): void
    {
        parent::setUp();
        config(['jwt.secret' => Str::random(64)]);
        Event::fake([MensajeNuevo::class]);

        $this->ana = User::factory()->create();
        $this->beto = User::factory()->create();
        $this->chat = Conversacion::factory()->individual($this->ana, $this->beto)->create();
    }

    private function enviar(User $emisor, array $datos = [], ?int $conversacionId = null, string $socket = '123.456')
    {
        // El guard recuerda al usuario de la petición anterior: se olvida para cambiar de usuario
        $this->app['auth']->forgetGuards();

        return $this->withToken($this->app->make(EmisorTokens::class)->emitirAcceso($emisor))
            ->withHeader('X-Socket-ID', $socket)
            ->postJson('/api/conversaciones/'.($conversacionId ?? $this->chat->id).'/mensajes', [
                'clientMessageId' => (string) Str::uuid(),
                'contenido' => 'Hola, Beto',
                ...$datos,
            ]);
    }

    public function test_responde_201_con_el_ack_despues_de_guardar(): void
    {
        $id = (string) Str::uuid();

        $respuesta = $this->enviar($this->ana, ['clientMessageId' => $id])
            ->assertCreated()
            ->assertJson([
                'conversacionId' => $this->chat->id,
                'seq' => 1,
                'emisorId' => $this->ana->id,
                'clientMessageId' => $id,
                'contenido' => 'Hola, Beto',
            ]);

        $this->assertSame(Mensaje::sole()->id, $respuesta->json('id'));
        $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}\.\d{3}Z$/', $respuesta->json('creadoEn'));
    }

    public function test_un_reintento_responde_200_con_el_mismo_mensaje_y_no_se_difunde_otra_vez(): void
    {
        $id = (string) Str::uuid();

        $primero = $this->enviar($this->ana, ['clientMessageId' => $id])->assertCreated();
        $this->enviar($this->ana, ['clientMessageId' => $id])->assertOk()->assertJson(['id' => $primero->json('id'), 'seq' => 1]);

        $this->assertSame(1, Mensaje::count());
        Event::assertDispatchedTimes(MensajeNuevo::class, 1);
    }

    public function test_difunde_mensaje_nuevo_a_los_participantes_menos_al_socket_que_envio(): void
    {
        $ack = $this->enviar($this->ana, socket: '987.654')->assertCreated();

        Event::assertDispatched(MensajeNuevo::class, function (MensajeNuevo $evento) use ($ack) {
            $sobre = $evento->broadcastWith();
            $canales = array_map(fn (PrivateChannel $c) => $c->name, $evento->broadcastOn());

            return $sobre['type'] === 'mensaje.nuevo'
                && $sobre['v'] === 1
                && $sobre['payload'] === $ack->json()
                && $canales === ['private-usuario.'.$this->ana->id, 'private-usuario.'.$this->beto->id]
                && $evento->socket === '987.654';
        });
    }

    public function test_rechaza_mensajes_de_mas_de_2000_caracteres(): void
    {
        $this->enviar($this->ana, ['contenido' => str_repeat('a', 2001)])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('contenido', 'errores');

        // 2 000 caracteres con tildes y emojis: cuenta caracteres, no bytes
        $this->enviar($this->ana, ['contenido' => str_repeat('ñ', 1999).'🙂'])->assertCreated();
    }

    public function test_rechaza_mensajes_vacios_y_client_message_id_invalido(): void
    {
        $this->enviar($this->ana, ['contenido' => '   '])->assertUnprocessable()->assertJsonValidationErrors('contenido', 'errores');
        $this->enviar($this->ana, ['clientMessageId' => 'no-es-uuid'])->assertUnprocessable()->assertJsonValidationErrors('clientMessageId', 'errores');

        $this->assertSame(0, Mensaje::count());
    }

    public function test_limita_a_20_mensajes_por_segundo_por_socket(): void
    {
        $this->freezeTime();

        for ($i = 0; $i < 20; $i++) {
            $this->enviar($this->ana)->assertCreated();
        }

        $this->enviar($this->ana)->assertTooManyRequests();

        // Otro dispositivo del mismo usuario tiene su propio cupo
        $this->enviar($this->ana, socket: '555.555')->assertCreated();
    }

    public function test_sin_token_responde_401(): void
    {
        $this->postJson('/api/conversaciones/'.$this->chat->id.'/mensajes', [
            'clientMessageId' => (string) Str::uuid(),
            'contenido' => 'Hola',
        ])->assertUnauthorized();
    }

    public function test_quien_no_participa_recibe_403_y_una_conversacion_inexistente_404(): void
    {
        $this->enviar(User::factory()->create())->assertForbidden();
        $this->enviar($this->ana, conversacionId: 999999)->assertNotFound();

        Event::assertNotDispatched(MensajeNuevo::class);
    }

    public function test_si_la_base_no_responde_devuelve_503_y_no_difunde(): void
    {
        $this->app->bind(MensajeRepositorio::class, fn () => new class extends MensajeRepositorioEloquent
        {
            public function crear(int $conversacionId, int $emisorId, int $seq, string $clientMessageId, string $contenido): Mensaje
            {
                $pdo = new PDOException('SQLSTATE[08006] server closed the connection unexpectedly');
                $pdo->errorInfo = ['08006', 7, 'server closed the connection unexpectedly'];

                throw new QueryException('pgsql', 'insert ...', [], $pdo);
            }
        });

        $this->enviar($this->ana)->assertStatus(503);

        $this->assertSame(0, Mensaje::count());
        Event::assertNotDispatched(MensajeNuevo::class);
    }
}
