<?php

namespace Tests\Feature;

use App\Exceptions\ApiException;
use App\Exceptions\ManejadorErrores;
use App\Exceptions\Mensajes\BaseDeDatosNoDisponible;
use App\Exceptions\TiempoReal\NoEsParticipante;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\TestCase;

class ManejadorErroresTest extends TestCase
{
    // Los 403 quedan en la bitácora (RegistrarAccesoDenegado): cada prueba deja la base como estaba
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Rutas de prueba que fallan a propósito, bajo /api como las de verdad
        Route::middleware('api')->prefix('api/prueba-errores')->group(function () {
            Route::get('/negocio', fn () => throw new ApiException('Solo los grupos tienen participantes.', 'NO_ES_GRUPO', 422));
            Route::get('/propia', fn () => throw new NoEsParticipante);
            Route::get('/inesperado', fn () => throw new RuntimeException('SQLSTATE[42P01] tabla secreta'));
            Route::get('/modelo', fn () => throw new ModelNotFoundException);
            Route::get('/protegida', fn () => 'ok')->middleware('auth:jwt');
            Route::post('/validacion', fn () => request()->validate(['nombre' => 'required'], ['nombre.required' => 'Escribe un nombre.']));
            Route::get('/limite', fn () => 'ok')->middleware('throttle:1,1');
            Route::get('/con-respuesta', fn () => abort(response()->json(['propia' => true], 418)));
            Route::get('/sin-base', fn () => throw new BaseDeDatosNoDisponible(new RuntimeException('SQLSTATE[08006] conexión rechazada')));
        });
    }

    private function assertFormatoEstandar($respuesta): void
    {
        $respuesta->assertJsonStructure(['codigo', 'mensaje', 'timestamp', 'traceId'])
            ->assertJsonMissingPath('message')
            ->assertJsonMissingPath('exception')
            ->assertJsonMissingPath('trace');

        $this->assertTrue(Str::isUuid($respuesta->json('traceId')));
        $this->assertSame($respuesta->json('traceId'), $respuesta->headers->get('X-Trace-Id'));
        $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}\.\d{3}Z$/', $respuesta->json('timestamp'));
    }

    public function test_una_api_exception_sale_con_su_codigo_y_su_estado(): void
    {
        $respuesta = $this->getJson('/api/prueba-errores/negocio')
            ->assertStatus(422)
            ->assertJson(['codigo' => 'NO_ES_GRUPO', 'mensaje' => 'Solo los grupos tienen participantes.']);

        $this->assertFormatoEstandar($respuesta);
    }

    public function test_las_excepciones_del_equipo_toman_el_codigo_del_nombre_de_la_clase(): void
    {
        $respuesta = $this->getJson('/api/prueba-errores/propia')
            ->assertForbidden()
            ->assertJson(['codigo' => 'NO_ES_PARTICIPANTE', 'mensaje' => 'No participas en esta conversación.']);

        $this->assertFormatoEstandar($respuesta);
    }

    public function test_un_error_inesperado_no_muestra_el_detalle_aunque_app_debug_sea_true(): void
    {
        config(['app.debug' => true]);
        Log::shouldReceive('channel')->with('parley')->andReturnSelf();
        Log::shouldReceive('error')->once()->withArgs(fn (string $texto) => str_contains($texto, 'tabla secreta'));
        Log::shouldReceive('error')->zeroOrMoreTimes(); // el log por defecto de Laravel

        $respuesta = $this->getJson('/api/prueba-errores/inesperado')
            ->assertStatus(500)
            ->assertJson(['codigo' => 'ERROR_INTERNO', 'mensaje' => 'Ocurrió un error inesperado. Intenta de nuevo.']);

        $this->assertFormatoEstandar($respuesta);
        $this->assertStringNotContainsString('SQLSTATE', $respuesta->getContent());
        $this->assertStringNotContainsString('.php', $respuesta->getContent());
    }

    public function test_el_503_de_la_base_caida_tambien_queda_en_el_log_parley(): void
    {
        // Laravel no reporta las HttpException: el manejador lo registra al armar la respuesta
        Log::shouldReceive('channel')->with('parley')->andReturnSelf();
        Log::shouldReceive('error')->once()->withArgs(fn (string $texto) => str_starts_with($texto, 'BASE_DE_DATOS_NO_DISPONIBLE: '));

        $this->assertFormatoEstandar($this->getJson('/api/prueba-errores/sin-base')
            ->assertStatus(503)
            ->assertJson(['codigo' => 'BASE_DE_DATOS_NO_DISPONIBLE']));
    }

    public function test_un_error_de_negocio_no_se_reporta_como_falla(): void
    {
        Exceptions::fake();

        $this->getJson('/api/prueba-errores/negocio')->assertStatus(422);
        $this->getJson('/api/prueba-errores/inesperado')->assertStatus(500);

        Exceptions::assertNotReported(ApiException::class);
        Exceptions::assertReported(RuntimeException::class);
    }

    public function test_las_de_laravel_salen_en_espanol_sin_datos_internos(): void
    {
        $this->assertFormatoEstandar($this->getJson('/api/prueba-errores/modelo')
            ->assertNotFound()->assertJson(['codigo' => 'NO_ENCONTRADO', 'mensaje' => 'Lo que buscas no existe.']));

        $this->assertFormatoEstandar($this->getJson('/api/no-existe')
            ->assertNotFound()->assertJson(['codigo' => 'NO_ENCONTRADO']));

        $this->assertFormatoEstandar($this->deleteJson('/api/salud')
            ->assertStatus(405)->assertJson(['codigo' => 'METODO_NO_PERMITIDO']));
    }

    public function test_sin_token_responde_401_estandar(): void
    {
        $this->assertFormatoEstandar($this->getJson('/api/prueba-errores/protegida')
            ->assertUnauthorized()
            ->assertJson(['codigo' => 'NO_AUTENTICADO', 'mensaje' => 'Inicia sesión para continuar.']));
    }

    public function test_la_validacion_trae_el_primer_error_y_el_detalle_por_campo(): void
    {
        $respuesta = $this->postJson('/api/prueba-errores/validacion', [])
            ->assertUnprocessable()
            ->assertJson(['codigo' => 'VALIDACION', 'mensaje' => 'Escribe un nombre.'])
            ->assertJsonValidationErrors(['nombre' => 'Escribe un nombre.'], 'errores');

        $this->assertFormatoEstandar($respuesta);
    }

    public function test_el_limite_de_peticiones_conserva_retry_after(): void
    {
        $this->getJson('/api/prueba-errores/limite')->assertOk();

        $respuesta = $this->getJson('/api/prueba-errores/limite')
            ->assertStatus(429)
            ->assertJson(['codigo' => 'DEMASIADAS_SOLICITUDES'])
            ->assertHeader('Retry-After');

        $this->assertFormatoEstandar($respuesta);
    }

    public function test_una_respuesta_ya_armada_se_respeta(): void
    {
        $this->getJson('/api/prueba-errores/con-respuesta')->assertStatus(418)->assertExactJson(['propia' => true]);
    }

    public function test_el_manejador_no_toca_una_respuesta_ya_armada(): void
    {
        // Laravel la devuelve antes de llegar al manejador; si llegara, se deja pasar igual
        $excepcion = new HttpResponseException(response()->json(['propia' => true], 418));

        $this->assertNull($this->app->make(ManejadorErrores::class)->responder($excepcion));
    }

    public function test_reusa_el_trace_id_del_cliente_si_es_un_uuid(): void
    {
        $id = (string) Str::uuid();

        $this->withHeader('X-Trace-Id', $id)->getJson('/api/prueba-errores/negocio')
            ->assertHeader('X-Trace-Id', $id)
            ->assertJson(['traceId' => $id]);

        $otro = $this->withHeader('X-Trace-Id', '<script>')->getJson('/api/prueba-errores/negocio');
        $this->assertNotSame('<script>', $otro->headers->get('X-Trace-Id'));
        $this->assertTrue(Str::isUuid($otro->headers->get('X-Trace-Id')));
    }

    public function test_las_respuestas_correctas_tambien_llevan_trace_id(): void
    {
        $this->assertTrue(Str::isUuid($this->getJson('/api/salud')->headers->get('X-Trace-Id')));
    }

    public function test_las_paginas_web_no_cambian_de_formato(): void
    {
        $this->get('/no-existe-esta-pagina')->assertNotFound()->assertDontSee('"codigo"', false);
    }
}
