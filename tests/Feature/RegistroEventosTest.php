<?php

namespace Tests\Feature;

use App\Contracts\EmisorTokens;
use App\Contracts\EventoSistemaRepositorio;
use App\Contracts\RegistroEventos;
use App\Enums\NivelEvento;
use App\Events\ConversacionActualizada;
use App\Models\EventoSistema;
use App\Models\User;
use App\Repositories\EventoSistemaRepositorioEloquent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\TestCase;

class RegistroEventosTest extends TestCase
{
    use RefreshDatabase;

    private function bitacora(): RegistroEventos
    {
        return $this->app->make(RegistroEventos::class);
    }

    public function test_guarda_el_evento_con_su_nivel_usuario_datos_y_trace_id(): void
    {
        $usuario = User::factory()->create();
        Context::add('traceId', $traceId = (string) Str::uuid());

        $this->bitacora()->advertencia('acceso.denegado', 'Intentó ver un chat ajeno', $usuario->id, ['conversacionId' => 7]);

        $evento = EventoSistema::sole();
        $this->assertSame(NivelEvento::Advertencia, $evento->nivel);
        $this->assertSame('acceso.denegado', $evento->tipo);
        $this->assertSame('Intentó ver un chat ajeno', $evento->descripcion);
        $this->assertSame($usuario->id, $evento->user_id);
        $this->assertSame(['conversacionId' => 7], $evento->datos);
        $this->assertSame($traceId, $evento->trace_id);
        $this->assertNotNull($evento->created_at);
    }

    public function test_cada_nivel_tiene_su_atajo(): void
    {
        $this->bitacora()->info('a.info', 'uno');
        $this->bitacora()->advertencia('a.advertencia', 'dos');
        $this->bitacora()->error('a.error', 'tres');

        $this->assertSame(
            ['a.info' => 'INFO', 'a.advertencia' => 'ADVERTENCIA', 'a.error' => 'ERROR'],
            EventoSistema::orderBy('id')->get()->mapWithKeys(fn (EventoSistema $e) => [$e->tipo => $e->nivel->value])->all(),
        );
    }

    public function test_tambien_lo_deja_en_el_log_parley(): void
    {
        Log::shouldReceive('channel')->with('parley')->andReturnSelf();
        Log::shouldReceive('log')->once()->with('error', 'reverb.caido: No respondió', \Mockery::on(fn (array $c) => $c['usuarioId'] === null && $c['intento'] === 3));

        $this->bitacora()->error('reverb.caido', 'No respondió', null, ['intento' => 3]);
    }

    public function test_si_la_base_falla_no_interrumpe_la_accion(): void
    {
        $this->app->bind(EventoSistemaRepositorio::class, fn () => new class extends EventoSistemaRepositorioEloquent
        {
            public function guardar(array $datos): EventoSistema
            {
                throw new RuntimeException('sin base');
            }
        });

        $this->bitacora()->info('algo.paso', 'Sin base de datos');

        $this->assertSame(0, EventoSistema::count());
    }

    public function test_un_insert_fallido_no_aborta_la_transaccion_de_quien_llama(): void
    {
        DB::transaction(function () {
            // user_id inexistente: la llave foránea rechaza el INSERT
            $this->bitacora()->info('cuenta.suspendida', 'Con un usuario que no existe', 999999);

            // Sin savepoint, PostgreSQL respondería "current transaction is aborted"
            User::factory()->create(['nombre_usuario' => 'sigue_viva']);
        });

        $this->assertSame(0, EventoSistema::count());
        $this->assertTrue(User::where('nombre_usuario', 'sigue_viva')->exists());
    }

    public function test_si_el_log_falla_igual_queda_en_la_base(): void
    {
        Log::shouldReceive('channel')->andThrow(new RuntimeException('disco lleno'));

        $this->bitacora()->info('algo.paso', 'Sin log');

        $this->assertSame('algo.paso', EventoSistema::sole()->tipo);
    }

    public function test_recorta_lo_que_no_cabe_en_la_tabla(): void
    {
        $this->bitacora()->info(str_repeat('t', 80), str_repeat('d', 300));

        $evento = EventoSistema::sole();
        $this->assertSame(60, mb_strlen($evento->tipo));
        $this->assertSame(255, mb_strlen($evento->descripcion));
    }

    public function test_crear_un_chat_y_un_grupo_queda_en_la_bitacora_con_el_trace_id_de_la_peticion(): void
    {
        config(['jwt.secret' => Str::random(64)]);
        Event::fake([ConversacionActualizada::class]);
        [$ana, $beto, $caro] = User::factory()->count(3)->create();
        $token = $this->app->make(EmisorTokens::class)->emitirAcceso($ana);

        $chat = $this->withToken($token)->postJson('/api/conversaciones', ['usuarioId' => $beto->id]);
        $grupo = $this->withToken($token)->postJson('/api/grupos', ['nombre' => 'G', 'participantes' => [$beto->id, $caro->id]]);

        $creada = EventoSistema::where('tipo', 'conversacion.creada')->sole();
        $this->assertSame($ana->id, $creada->user_id);
        $this->assertSame($chat->json('id'), $creada->datos['conversacionId']);
        $this->assertSame($chat->headers->get('X-Trace-Id'), $creada->trace_id);

        $grupoCreado = EventoSistema::where('tipo', 'grupo.creado')->sole();
        $this->assertSame('Creó el grupo "G"', $grupoCreado->descripcion);
        $this->assertSame([$beto->id, $caro->id], $grupoCreado->datos['participantes']);
        $this->assertSame($grupo->headers->get('X-Trace-Id'), $grupoCreado->trace_id);
    }
}
