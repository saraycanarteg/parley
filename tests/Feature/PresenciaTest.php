<?php

namespace Tests\Feature;

use App\Contracts\FuentePresencia;
use App\Contracts\SesionWsRepositorio;
use App\Exceptions\TiempoReal\PresenciaNoDisponible;
use App\Models\EventoSistema;
use App\Models\SesionWs;
use App\Models\User;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class PresenciaTest extends TestCase
{
    use RefreshDatabase;

    private const DESCONEXION = '2026-12-10 09:05:00';

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /** Reemplaza a Reverb: devuelve quién "está" en el canal de presencia. */
    private function reverbConectados(User ...$usuarios): void
    {
        $ids = array_map(fn (User $u) => $u->id, $usuarios);

        $this->app->instance(FuentePresencia::class, new class($ids) implements FuentePresencia
        {
            public function __construct(private array $ids) {}

            public function usuariosConectados(): array
            {
                return $this->ids;
            }
        });
    }

    public function test_al_conectarse_queda_en_linea_y_se_registra_en_la_bitacora(): void
    {
        Carbon::setTestNow('2026-12-10 09:00:00');
        $ana = User::factory()->create();
        $this->reverbConectados($ana);

        $this->artisan('presencia:sincronizar')
            ->expectsOutput('Conectados: 1. Desconectados: 0.')
            ->assertSuccessful();

        $sesion = SesionWs::where('user_id', $ana->id)->sole();
        $this->assertTrue($sesion->en_linea);
        $this->assertTrue($sesion->conectado_en->equalTo(Carbon::now()));
        $this->assertTrue($ana->fresh()->ultima_conexion->equalTo(Carbon::now()));
        $this->assertSame(1, EventoSistema::where(['tipo' => 'ws.conectado', 'user_id' => $ana->id])->count());
    }

    public function test_al_salir_del_canal_queda_desconectado_con_su_ultima_conexion(): void
    {
        $ana = User::factory()->create();
        $beto = User::factory()->create();

        Carbon::setTestNow('2026-12-10 09:00:00');
        $this->reverbConectados($ana, $beto);
        $this->artisan('presencia:sincronizar')->assertSuccessful();

        Carbon::setTestNow(self::DESCONEXION);
        $this->reverbConectados($beto);
        $this->artisan('presencia:sincronizar')
            ->expectsOutput('Conectados: 0. Desconectados: 1.')
            ->assertSuccessful();

        $sesion = SesionWs::where('user_id', $ana->id)->sole();
        $this->assertFalse($sesion->en_linea);
        $this->assertTrue($sesion->desconectado_en->equalTo(Carbon::parse(self::DESCONEXION)));
        $this->assertTrue($ana->fresh()->ultima_conexion->equalTo(Carbon::parse(self::DESCONEXION)));
        $this->assertTrue(SesionWs::where('user_id', $beto->id)->sole()->en_linea);
        $this->assertSame(1, EventoSistema::where('tipo', 'ws.desconectado')->count());
    }

    public function test_reconectarse_actualiza_la_misma_fila_de_sesion(): void
    {
        $ana = User::factory()->create();
        $repositorio = $this->app->make(SesionWsRepositorio::class);

        $repositorio->registrarCambios([$ana->id], [], Carbon::parse('2026-12-10 08:00'));
        $repositorio->registrarCambios([], [$ana->id], Carbon::parse('2026-12-10 08:10'));
        $repositorio->registrarCambios([$ana->id], [], Carbon::parse('2026-12-10 08:20'));

        $this->assertSame(1, SesionWs::where('user_id', $ana->id)->count());
        $this->assertSame([$ana->id], $repositorio->idsEnLinea());
        $this->assertSame(3, EventoSistema::where('user_id', $ana->id)->count());
    }

    public function test_si_reverb_no_responde_no_cambia_nada(): void
    {
        $ana = User::factory()->create();
        $this->reverbConectados($ana);
        $this->artisan('presencia:sincronizar')->assertSuccessful();

        $this->app->instance(FuentePresencia::class, new class implements FuentePresencia
        {
            public function usuariosConectados(): array
            {
                throw new PresenciaNoDisponible;
            }
        });

        $this->artisan('presencia:sincronizar')->assertFailed();

        $this->assertTrue(SesionWs::where('user_id', $ana->id)->sole()->en_linea);
        $this->assertSame(0, EventoSistema::where('tipo', 'ws.desconectado')->count());
    }

    public function test_el_scheduler_lo_corre_cada_30_segundos(): void
    {
        $tarea = collect($this->app->make(Schedule::class)->events())
            ->first(fn ($evento) => str_contains($evento->command, 'presencia:sincronizar'));

        $this->assertNotNull($tarea);
        $this->assertSame(30, $tarea->repeatSeconds);
    }
}
