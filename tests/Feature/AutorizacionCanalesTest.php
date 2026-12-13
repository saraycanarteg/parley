<?php

namespace Tests\Feature;

use App\Contracts\EmisorTokens;
use App\Models\SesionWs;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Str;
use Tests\TestCase;

class AutorizacionCanalesTest extends TestCase
{
    use RefreshDatabase;

    private const SOCKET = '1234.5678';

    private const AUTORIZAR_CANAL = '/api/broadcasting/auth';

    private const AUTORIZAR_USUARIO = '/api/broadcasting/user-auth';

    protected function setUp(): void
    {
        parent::setUp();
        config(['jwt.secret' => Str::random(64)]);

        // En las pruebas el broadcaster es "null", que no revisa nada. Se usa reverb
        // (protocolo Pusher) para que la firma y la autorización se hagan de verdad.
        // No se conecta a Reverb: solo firma con la clave secreta.
        config([
            'broadcasting.default' => 'reverb',
            'broadcasting.connections.reverb.key' => 'clave-prueba',
            'broadcasting.connections.reverb.secret' => 'secreto-prueba',
            'broadcasting.connections.reverb.app_id' => 'parley-prueba',
        ]);
        Broadcast::forgetDrivers();
        require base_path('routes/channels.php');

        Broadcast::channel('prueba.{id}', fn (User $usuario, int $id) => $usuario->id === $id);
    }

    private function token(User $usuario): string
    {
        return $this->app->make(EmisorTokens::class)->emitirAcceso($usuario);
    }

    public function test_sin_token_no_autoriza_canales(): void
    {
        $this->postJson(self::AUTORIZAR_CANAL, [
            'socket_id' => self::SOCKET,
            'channel_name' => 'private-prueba.1',
        ])->assertUnauthorized();
    }

    public function test_la_sesion_web_no_sirve_para_los_canales(): void
    {
        $usuario = User::factory()->create();

        $this->actingAs($usuario, 'web')->postJson(self::AUTORIZAR_CANAL, [
            'socket_id' => self::SOCKET,
            'channel_name' => 'private-prueba.'.$usuario->id,
        ])->assertUnauthorized();
    }

    public function test_autoriza_el_canal_propio(): void
    {
        $usuario = User::factory()->create();

        $this->withToken($this->token($usuario))->postJson(self::AUTORIZAR_CANAL, [
            'socket_id' => self::SOCKET,
            'channel_name' => 'private-prueba.'.$usuario->id,
        ])->assertOk()->assertJsonStructure(['auth']);
    }

    public function test_rechaza_el_canal_de_otro_usuario(): void
    {
        $usuario = User::factory()->create();
        $otro = User::factory()->create();

        $this->withToken($this->token($usuario))->postJson(self::AUTORIZAR_CANAL, [
            'socket_id' => self::SOCKET,
            'channel_name' => 'private-prueba.'.$otro->id,
        ])->assertForbidden();
    }

    public function test_cualquier_usuario_autenticado_entra_al_canal_de_presencia(): void
    {
        $usuario = User::factory()->create();

        $respuesta = $this->withToken($this->token($usuario))->postJson(self::AUTORIZAR_CANAL, [
            'socket_id' => self::SOCKET,
            'channel_name' => 'presence-en-linea',
        ])->assertOk()->assertJsonStructure(['auth', 'channel_data']);

        $datos = json_decode($respuesta->json('channel_data'), true);
        $this->assertSame((string) $usuario->id, $datos['user_id']);
        $this->assertSame($usuario->id, $datos['user_info']['id']);
        $this->assertSame($usuario->nombre_usuario, $datos['user_info']['nombreUsuario']);
    }

    public function test_sin_token_no_entra_al_canal_de_presencia(): void
    {
        $this->postJson(self::AUTORIZAR_CANAL, [
            'socket_id' => self::SOCKET,
            'channel_name' => 'presence-en-linea',
        ])->assertUnauthorized();
    }

    public function test_sin_token_no_identifica_la_conexion(): void
    {
        $this->postJson(self::AUTORIZAR_USUARIO, ['socket_id' => self::SOCKET])
            ->assertUnauthorized();
    }

    public function test_identifica_la_conexion_con_los_datos_publicos_del_usuario(): void
    {
        $usuario = User::factory()->create();

        $respuesta = $this->withToken($this->token($usuario))
            ->postJson(self::AUTORIZAR_USUARIO, ['socket_id' => self::SOCKET])
            ->assertOk()
            ->assertJsonStructure(['auth', 'user_data']);

        $datos = json_decode($respuesta->json('user_data'), true);
        $this->assertSame((string) $usuario->id, $datos['id']);
        $this->assertSame($usuario->nombre_usuario, $datos['user_info']['nombreUsuario']);
        $this->assertArrayNotHasKey('email', $datos['user_info']);
    }

    public function test_identificarse_anota_cuando_vence_el_token(): void
    {
        $usuario = User::factory()->create();

        $this->withToken($this->token($usuario))
            ->postJson(self::AUTORIZAR_USUARIO, ['socket_id' => self::SOCKET])
            ->assertOk();

        $this->assertNotNull(SesionWs::where('user_id', $usuario->id)->sole()->token_expira_en);
    }

    public function test_un_token_invalido_no_autoriza_canales(): void
    {
        $usuario = User::factory()->create();

        $this->withToken('token.falso.123')->postJson(self::AUTORIZAR_CANAL, [
            'socket_id' => self::SOCKET,
            'channel_name' => 'private-prueba.'.$usuario->id,
        ])->assertUnauthorized();
    }

    public function test_una_cuenta_suspendida_no_se_conecta_aunque_su_token_siga_vigente(): void
    {
        $usuario = User::factory()->suspendido()->create();

        $this->withToken($this->token($usuario))
            ->postJson(self::AUTORIZAR_USUARIO, ['socket_id' => self::SOCKET])
            ->assertUnauthorized();
    }
}
