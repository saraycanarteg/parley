<?php

namespace Tests\Feature;

use App\Contracts\EmisorTokens;
use App\Enums\NivelEvento;
use App\Models\Conversacion;
use App\Models\EventoSistema;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Tests\TestCase;

class RolYAccesosDenegadosTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['jwt.secret' => Str::random(64)]);

        Route::middleware(['api', 'auth:jwt', 'rol:ADMINISTRADOR'])
            ->get('/api/prueba-rol', fn () => response()->json(['ok' => true]));
    }

    private function como(User $usuario): static
    {
        $this->app['auth']->forgetGuards();

        return $this->withToken($this->app->make(EmisorTokens::class)->emitirAcceso($usuario));
    }

    public function test_un_administrador_pasa(): void
    {
        $this->como(User::factory()->administrador()->create())->getJson('/api/prueba-rol')->assertOk();

        $this->assertSame(0, EventoSistema::count());
    }

    public function test_un_usuario_comun_recibe_403_y_queda_en_la_bitacora(): void
    {
        $usuario = User::factory()->create();

        $respuesta = $this->como($usuario)->getJson('/api/prueba-rol')
            ->assertForbidden()
            ->assertJson(['codigo' => 'ROL_INSUFICIENTE', 'mensaje' => 'Esta sección es solo para administradores.']);

        $evento = EventoSistema::sole();
        $this->assertSame('acceso.denegado', $evento->tipo);
        $this->assertSame(NivelEvento::Advertencia, $evento->nivel);
        $this->assertSame($usuario->id, $evento->user_id);
        $this->assertSame('GET /api/prueba-rol', $evento->descripcion);
        $this->assertEquals(['metodo' => 'GET', 'ruta' => '/api/prueba-rol', 'codigo' => 'ROL_INSUFICIENTE'], $evento->datos); // jsonb reordena las claves
        $this->assertSame($respuesta->headers->get('X-Trace-Id'), $evento->trace_id);
    }

    public function test_sin_token_es_401_y_no_cuenta_como_acceso_denegado(): void
    {
        $this->getJson('/api/prueba-rol')->assertUnauthorized();

        $this->assertSame(0, EventoSistema::count());
    }

    public function test_tambien_registra_el_403_de_una_conversacion_ajena(): void
    {
        [$ana, $beto, $intruso] = User::factory()->count(3)->create();
        $chat = Conversacion::factory()->individual($ana, $beto)->create();

        $this->como($intruso)->getJson('/api/conversaciones/'.$chat->id)->assertForbidden();
        $this->como($intruso)->getJson('/api/conversaciones/'.$chat->id.'/mensajes')->assertForbidden();

        $eventos = EventoSistema::where('tipo', 'acceso.denegado')->orderBy('id')->get();
        $this->assertCount(2, $eventos);
        $this->assertSame([$intruso->id, $intruso->id], $eventos->pluck('user_id')->all());
        $this->assertSame('NO_ES_PARTICIPANTE', $eventos[1]->datos['codigo']);
    }

    public function test_y_el_de_un_canal_de_reverb_ajeno(): void
    {
        config([
            'broadcasting.default' => 'reverb',
            'broadcasting.connections.reverb.key' => 'clave-prueba',
            'broadcasting.connections.reverb.secret' => 'secreto-prueba',
            'broadcasting.connections.reverb.app_id' => 'parley-prueba',
        ]);
        Broadcast::forgetDrivers();
        require base_path('routes/channels.php');

        [$ana, $beto] = User::factory()->count(2)->create();

        $this->como($ana)->postJson('/api/broadcasting/auth', [
            'socket_id' => '1234.5678',
            'channel_name' => 'private-usuario.'.$beto->id,
        ])->assertForbidden();

        $evento = EventoSistema::where('tipo', 'acceso.denegado')->sole();
        $this->assertSame($ana->id, $evento->user_id);
        $this->assertSame('private-usuario.'.$beto->id, $evento->datos['canal']);
    }
}
