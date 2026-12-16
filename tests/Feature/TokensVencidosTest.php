<?php

namespace Tests\Feature;

use App\Contracts\CerradorConexiones;
use App\Contracts\EmisorTokens;
use App\Contracts\SesionWsRepositorio;
use App\Contracts\VigilanteTokens;
use App\Enums\NivelEvento;
use App\Exceptions\TiempoReal\PresenciaNoDisponible;
use App\Models\EventoSistema;
use App\Models\SesionWs;
use App\Models\User;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Tests\TestCase;

class TokensVencidosTest extends TestCase
{
    use RefreshDatabase;

    private const VENCE = '2026-12-10 10:00:00';

    private const VENCE_RENOVADO = '2026-12-10 10:15:00';

    /** Reemplaza a Reverb: anota a quién se le cerraron las conexiones. */
    private object $reverb;

    protected function setUp(): void
    {
        parent::setUp();
        config(['jwt.secret' => Str::random(64)]);

        $this->reverb = new class implements CerradorConexiones
        {
            public array $cerrados = [];

            public bool $caido = false;

            public function cerrarConexionesDe(int $usuarioId): void
            {
                if ($this->caido) {
                    throw new PresenciaNoDisponible;
                }

                $this->cerrados[] = $usuarioId;
            }
        };
        $this->app->instance(CerradorConexiones::class, $this->reverb);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function sesiones(): SesionWsRepositorio
    {
        return $this->app->make(SesionWsRepositorio::class);
    }

    public function test_registrar_anota_el_vencimiento_del_token(): void
    {
        Carbon::setTestNow(self::VENCE);
        $ana = User::factory()->create();
        $token = $this->app->make(EmisorTokens::class)->emitirAcceso($ana);

        $this->app->make(VigilanteTokens::class)->registrar($ana, $token);

        // El token de acceso dura 15 minutos
        $this->assertTrue(SesionWs::where('user_id', $ana->id)->sole()->token_expira_en->equalTo(self::VENCE_RENOVADO));
    }

    public function test_un_token_de_otro_usuario_o_invalido_no_se_anota(): void
    {
        $ana = User::factory()->create();
        $tokenDeBeto = $this->app->make(EmisorTokens::class)->emitirAcceso(User::factory()->create());

        $this->app->make(VigilanteTokens::class)->registrar($ana, $tokenDeBeto);
        $this->app->make(VigilanteTokens::class)->registrar($ana, 'basura');

        $this->assertSame(0, SesionWs::where('user_id', $ana->id)->count());
    }

    public function test_cierra_las_conexiones_con_token_vencido_y_lo_deja_en_la_bitacora(): void
    {
        $vencida = User::factory()->create();
        $vigente = User::factory()->create();
        $this->sesiones()->registrarVencimientoToken($vencida->id, Carbon::parse(self::VENCE));
        $this->sesiones()->registrarVencimientoToken($vigente->id, Carbon::parse('2026-12-10 10:20:00'));

        Carbon::setTestNow('2026-12-10 10:00:30');
        $this->artisan('conexiones:cerrar-vencidas')
            ->expectsOutput('Conexiones cerradas por token vencido: 1.')
            ->assertSuccessful();

        $this->assertSame([$vencida->id], $this->reverb->cerrados);
        $this->assertNull(SesionWs::where('user_id', $vencida->id)->sole()->token_expira_en);
        $evento = EventoSistema::where(['tipo' => 'ws.token_vencido', 'user_id' => $vencida->id])->sole();
        $this->assertSame(NivelEvento::Advertencia, $evento->nivel);

        // Ya cerrada, la siguiente vuelta no la vuelve a cerrar
        $this->artisan('conexiones:cerrar-vencidas')->expectsOutput('Conexiones cerradas por token vencido: 0.');
        $this->assertSame([$vencida->id], $this->reverb->cerrados);
    }

    public function test_renovar_el_token_evita_el_cierre_y_uno_viejo_no_lo_acorta(): void
    {
        $ana = User::factory()->create();
        $this->sesiones()->registrarVencimientoToken($ana->id, Carbon::parse(self::VENCE));
        $this->sesiones()->registrarVencimientoToken($ana->id, Carbon::parse(self::VENCE_RENOVADO)); // renovó
        $this->sesiones()->registrarVencimientoToken($ana->id, Carbon::parse('2026-12-10 09:50:00')); // otra pestaña, token viejo

        Carbon::setTestNow('2026-12-10 10:05:00');
        $this->artisan('conexiones:cerrar-vencidas')->assertSuccessful();

        $this->assertSame([], $this->reverb->cerrados);
        $this->assertTrue(SesionWs::where('user_id', $ana->id)->sole()->token_expira_en->equalTo(self::VENCE_RENOVADO));
    }

    public function test_si_reverb_no_responde_queda_anotado_para_la_proxima_vuelta(): void
    {
        $ana = User::factory()->create();
        $this->sesiones()->registrarVencimientoToken($ana->id, Carbon::parse(self::VENCE));
        Carbon::setTestNow('2026-12-10 10:01:00');

        $this->reverb->caido = true;
        $this->artisan('conexiones:cerrar-vencidas')->expectsOutput('Conexiones cerradas por token vencido: 0.');
        $this->assertNotNull(SesionWs::where('user_id', $ana->id)->sole()->token_expira_en);

        $this->reverb->caido = false;
        $this->artisan('conexiones:cerrar-vencidas')->expectsOutput('Conexiones cerradas por token vencido: 1.');
        $this->assertSame([$ana->id], $this->reverb->cerrados);
    }

    public function test_el_scheduler_lo_corre_cada_30_segundos(): void
    {
        $tarea = collect($this->app->make(Schedule::class)->events())
            ->first(fn ($evento) => str_contains($evento->command, 'conexiones:cerrar-vencidas'));

        $this->assertNotNull($tarea);
        $this->assertSame(30, $tarea->repeatSeconds);
    }
}
