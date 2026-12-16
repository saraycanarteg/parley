<?php

namespace Tests\Feature;

use App\Contracts\EmisorTokens;
use App\Models\EventoSistema;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Tests\TestCase;

class ConsultaBitacoraTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $dome;

    protected function setUp(): void
    {
        parent::setUp();
        config(['jwt.secret' => Str::random(64)]);

        $this->admin = User::factory()->administrador()->create();
        $this->dome = User::factory()->create(['nombre' => 'Dome', 'nombre_usuario' => 'dome']);

        $this->evento('INFO', 'login.exitoso', $this->dome, '2026-12-08 10:00:00');
        $this->evento('ADVERTENCIA', 'login.fallido', null, '2026-12-09 11:00:00');
        $this->evento('ADVERTENCIA', 'acceso.denegado', $this->dome, '2026-12-10 12:00:00');
        $this->evento('ERROR', 'ws.cierre_fallido', $this->admin, '2026-12-10 23:59:00');
    }

    private function evento(string $nivel, string $tipo, ?User $usuario, string $cuando): void
    {
        $evento = EventoSistema::create([
            'nivel' => $nivel,
            'tipo' => $tipo,
            'descripcion' => "Evento {$tipo}",
            'user_id' => $usuario?->id,
            'trace_id' => (string) Str::uuid(),
            'ip' => '10.0.0.1',
            'datos' => ['de' => 'prueba'],
        ]);

        // created_at lo pone la base; aquí se fija para probar los filtros de fecha
        $evento->forceFill(['created_at' => Carbon::parse($cuando, 'UTC')])->save();
    }

    private function consultar(string $consulta = '', ?User $quien = null)
    {
        $this->app['auth']->forgetGuards();

        return $this->withToken($this->app->make(EmisorTokens::class)->emitirAcceso($quien ?? $this->admin))
            ->getJson('/api/admin/eventos'.($consulta === '' ? '' : '?'.$consulta));
    }

    private function tipos($respuesta): array
    {
        return array_column($respuesta->json('eventos'), 'tipo');
    }

    public function test_devuelve_los_eventos_del_mas_reciente_al_mas_antiguo(): void
    {
        $respuesta = $this->consultar()
            ->assertOk()
            ->assertJson(['pagina' => 1, 'porPagina' => 10, 'total' => 4, 'ultimaPagina' => 1])
            ->assertJsonPath('eventos.0', fn (array $e) => $e['tipo'] === 'ws.cierre_fallido'
                && $e['nivel'] === 'ERROR'
                && $e['usuario']['id'] === $this->admin->id
                && $e['ip'] === '10.0.0.1'
                && $e['datos'] === ['de' => 'prueba']
                && $e['creadoEn'] === '2026-12-10T23:59:00.000Z'
                && Str::isUuid($e['traceId']));

        $this->assertSame(['ws.cierre_fallido', 'acceso.denegado', 'login.fallido', 'login.exitoso'], $this->tipos($respuesta));
        $this->assertNull($respuesta->json('eventos.2.usuario'));
    }

    public function test_filtra_por_nivel_usuario_y_tipo_por_prefijo(): void
    {
        $this->assertSame(['acceso.denegado', 'login.fallido'], $this->tipos($this->consultar('nivel=ADVERTENCIA')));
        $this->assertSame(['acceso.denegado', 'login.exitoso'], $this->tipos($this->consultar('usuarioId='.$this->dome->id)));
        $this->assertSame(['login.fallido', 'login.exitoso'], $this->tipos($this->consultar('tipo=login')));
        $this->assertSame(['login.fallido'], $this->tipos($this->consultar('tipo=login&nivel=ADVERTENCIA')));

        // Los comodines de LIKE se toman como texto
        $this->assertSame([], $this->tipos($this->consultar('tipo=%25')));
    }

    public function test_filtra_por_fechas_y_hasta_incluye_todo_el_dia(): void
    {
        $this->assertSame(['ws.cierre_fallido', 'acceso.denegado'], $this->tipos($this->consultar('desde=2026-12-10')));
        $this->assertSame(['login.fallido', 'login.exitoso'], $this->tipos($this->consultar('hasta=2026-12-09')));
        $this->assertSame(['ws.cierre_fallido', 'acceso.denegado', 'login.fallido'], $this->tipos($this->consultar('desde=2026-12-09&hasta=2026-12-10')));
        $this->assertSame(['acceso.denegado'], $this->tipos($this->consultar('desde=2026-12-10T11:00:00Z&hasta=2026-12-10T13:00:00Z')));
    }

    public function test_pagina_los_resultados(): void
    {
        $this->consultar('porPagina=3')->assertJson(['total' => 4, 'ultimaPagina' => 2])->assertJsonCount(3, 'eventos');
        $this->consultar('porPagina=3&pagina=2')->assertJsonCount(1, 'eventos')->assertJsonPath('eventos.0.tipo', 'login.exitoso');
    }

    public function test_valida_los_filtros(): void
    {
        $this->consultar('nivel=GRAVE')->assertUnprocessable()->assertJsonValidationErrors('nivel', 'errores');
        $this->consultar('desde=ayer-no')->assertUnprocessable()->assertJsonValidationErrors('desde', 'errores');
        $this->consultar('desde=2026-12-10&hasta=2026-12-01')
            ->assertUnprocessable()
            ->assertJson(['mensaje' => 'hasta no puede ser anterior a desde.']);
        $this->consultar('porPagina=500')->assertUnprocessable()->assertJsonValidationErrors('porPagina', 'errores');
    }

    public function test_solo_para_administradores(): void
    {
        $this->consultar('', $this->dome)->assertForbidden()->assertJson(['codigo' => 'ROL_INSUFICIENTE']);

        // El intento queda en la misma bitácora
        $this->assertSame(1, EventoSistema::where('tipo', 'acceso.denegado')->where('datos->ruta', '/api/admin/eventos')->count());
    }
}
