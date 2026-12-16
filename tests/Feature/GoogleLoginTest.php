<?php

namespace Tests\Feature;

use App\Contracts\EmisorTokens;
use App\Contracts\ProveedorGoogle;
use App\Exceptions\Auth\CredencialesInvalidas;
use App\Models\EventoSistema;
use App\Models\RefreshToken;
use App\Models\User;
use App\Services\Google\CuentaGoogle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class GoogleLoginTest extends TestCase
{
    use RefreshDatabase;

    private const COOKIE = 'parley_google_estado';

    private const EMAIL = 'ana@gmail.com';

    private const FOTO = 'https://lh3.googleusercontent.com/a/ana';

    private const URL_GOOGLE = 'https://accounts.google.test/auth?state=';

    private const RUTA_REDIRECT = '/api/auth/google/redirect';

    private const RUTA_LOGIN = '/api/auth/login';

    private const DESTINO_ERROR = '/login?aviso=google-error';

    protected function setUp(): void
    {
        parent::setUp();
        config(['jwt.secret' => Str::random(64)]);
    }

    private function cuenta(array $cambios = []): CuentaGoogle
    {
        return new CuentaGoogle(...$cambios + [
            'id' => 'google-111',
            'email' => self::EMAIL,
            'emailVerificado' => true,
            'nombre' => 'Ana Pérez',
            'fotoUrl' => self::FOTO,
        ]);
    }

    /** Un Google de mentira: devuelve la cuenta que se le pase, o falla, y guarda los códigos que recibió. */
    private function google(?CuentaGoogle $cuenta = null, ?CredencialesInvalidas $falla = null): object
    {
        $google = new class($cuenta ?? $this->cuenta(), $falla, self::URL_GOOGLE) implements ProveedorGoogle
        {
            /** @var list<string> */
            public array $codigos = [];

            public function __construct(private readonly CuentaGoogle $cuenta, private readonly ?CredencialesInvalidas $falla, private readonly string $urlBase) {}

            public function urlDeAutorizacion(string $estado): string
            {
                return $this->urlBase.$estado;
            }

            public function cuentaConCodigo(string $codigo): CuentaGoogle
            {
                $this->codigos[] = $codigo;

                return $this->falla ? throw $this->falla : $this->cuenta;
            }
        };

        $this->app->instance(ProveedorGoogle::class, $google);

        return $google;
    }

    /** El navegador vuelve de Google con el estado que guardó la cookie (la API no cifra cookies). */
    private function volverDeGoogle(string $consulta = 'state=abc&code=codigo-de-google', string $estado = 'abc')
    {
        return $this->withUnencryptedCookie(self::COOKIE, $estado)->get('/api/auth/google/callback?'.$consulta);
    }

    /** @return array{tokenAcceso: string, tokenRefresco: string, usuario: array<string, mixed>} */
    private function sesionDelFragmento($respuesta): array
    {
        $respuesta->assertRedirectContains('/auth/google/retorno#');
        parse_str(parse_url($respuesta->headers->get('Location'), PHP_URL_FRAGMENT), $datos);
        $datos['usuario'] = json_decode($datos['usuario'], true);

        return $datos;
    }

    public function test_redirect_manda_a_google_con_un_estado_que_tambien_guarda_en_una_cookie(): void
    {
        $this->google();

        $respuesta = $this->get(self::RUTA_REDIRECT)->assertRedirectContains(self::URL_GOOGLE);

        $cookie = $respuesta->getCookie(self::COOKIE, false);
        $this->assertSame(40, strlen($cookie->getValue()));
        $this->assertSame(self::URL_GOOGLE.$cookie->getValue(), $respuesta->headers->get('Location'));
        $this->assertTrue($cookie->isHttpOnly());
        $this->assertSame('lax', $cookie->getSameSite());
        $this->assertSame('/api/auth/google', $cookie->getPath());
        $this->assertGreaterThan(now()->addMinutes(9)->getTimestamp(), $cookie->getExpiresTime());
    }

    public function test_cada_redirect_usa_un_estado_distinto(): void
    {
        $this->google();

        $primero = $this->get(self::RUTA_REDIRECT)->getCookie(self::COOKIE, false)->getValue();
        $segundo = $this->get(self::RUTA_REDIRECT)->getCookie(self::COOKIE, false)->getValue();

        $this->assertNotSame($primero, $segundo);
    }

    public function test_la_primera_vez_crea_la_cuenta_y_entrega_la_sesion(): void
    {
        $google = $this->google();

        $sesion = $this->sesionDelFragmento($this->volverDeGoogle());

        $this->assertSame(['codigo-de-google'], $google->codigos);

        $usuario = User::sole();
        $this->assertSame('google-111', $usuario->google_id);
        $this->assertSame(self::EMAIL, $usuario->email);
        $this->assertSame('Ana Pérez', $usuario->nombre);
        $this->assertSame('ana', $usuario->nombre_usuario);
        $this->assertSame(self::FOTO, $usuario->foto_url);
        $this->assertNull($usuario->password);
        $this->assertSame('USUARIO', $usuario->rol->value);

        $this->assertSame($usuario->id, $sesion['usuario']['id']);
        $this->assertSame(self::EMAIL, $sesion['usuario']['email']);
        $this->assertArrayNotHasKey('password', $sesion['usuario']);
        $this->assertSame($usuario->id, $this->app->make(EmisorTokens::class)->validar($sesion['tokenAcceso'])['sub']);
        $this->assertSame(hash('sha256', $sesion['tokenRefresco']), RefreshToken::sole()->token_hash);
    }

    public function test_el_token_de_la_sesion_con_google_sirve_en_la_api_y_se_renueva(): void
    {
        $this->google();
        $sesion = $this->sesionDelFragmento($this->volverDeGoogle());

        $this->withToken($sesion['tokenAcceso'])->getJson('/api/usuarios?q=an')->assertOk();
        $this->postJson('/api/auth/refresh', ['tokenRefresco' => $sesion['tokenRefresco']])->assertOk();
    }

    public function test_la_respuesta_no_se_guarda_en_cache_y_borra_la_cookie_del_estado(): void
    {
        $this->google();

        $respuesta = $this->volverDeGoogle();

        $this->assertStringContainsString('no-store', $respuesta->headers->get('Cache-Control'));
        $this->assertTrue($respuesta->getCookie(self::COOKIE, false)->isCleared());
    }

    public function test_la_segunda_vez_entra_a_la_misma_cuenta(): void
    {
        $this->google();

        $this->volverDeGoogle();
        $this->sesionDelFragmento($this->volverDeGoogle());

        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseCount('refresh_tokens', 2);
    }

    public function test_vincula_la_cuenta_que_ya_existia_con_ese_correo(): void
    {
        $existente = User::factory()->create(['email' => self::EMAIL, 'nombre' => 'Ana de siempre', 'foto_url' => null]);
        $this->google();

        $sesion = $this->sesionDelFragmento($this->volverDeGoogle());

        $this->assertDatabaseCount('users', 1);
        $existente->refresh();
        $this->assertSame($existente->id, $sesion['usuario']['id']);
        $this->assertSame('google-111', $existente->google_id);
        $this->assertSame('Ana de siempre', $existente->nombre);
        $this->assertSame(self::FOTO, $existente->foto_url);
        // Sigue pudiendo entrar con su contraseña
        $this->postJson(self::RUTA_LOGIN, ['email' => self::EMAIL, 'password' => 'Parley123'])->assertOk();
    }

    public function test_al_vincular_conserva_la_foto_que_ya_tenia(): void
    {
        $existente = User::factory()->create(['email' => self::EMAIL, 'foto_url' => '/storage/fotos/mia.jpg']);
        $this->google();

        $this->volverDeGoogle();

        $this->assertSame('/storage/fotos/mia.jpg', $existente->refresh()->foto_url);
    }

    public function test_si_la_cuenta_ya_estaba_vinculada_manda_la_cuenta_de_google_aunque_cambie_el_correo(): void
    {
        $vinculada = User::factory()->create(['email' => 'viejo@correo.test', 'google_id' => 'google-111']);
        $this->google();

        $sesion = $this->sesionDelFragmento($this->volverDeGoogle());

        $this->assertSame($vinculada->id, $sesion['usuario']['id']);
        $this->assertDatabaseCount('users', 1);
    }

    public function test_no_vincula_un_correo_que_google_no_verifico(): void
    {
        $existente = User::factory()->create(['email' => self::EMAIL]);
        $this->google($this->cuenta(['emailVerificado' => false]));

        $this->volverDeGoogle()->assertRedirect(url(self::DESTINO_ERROR));

        $this->assertNull($existente->refresh()->google_id);
        $this->assertDatabaseCount('refresh_tokens', 0);
    }

    public function test_no_crea_cuentas_con_un_correo_sin_verificar(): void
    {
        $this->google($this->cuenta(['emailVerificado' => false]));

        $this->volverDeGoogle()->assertRedirect(url(self::DESTINO_ERROR));

        $this->assertDatabaseCount('users', 0);
    }

    public function test_no_pisa_un_correo_vinculado_a_otra_cuenta_de_google(): void
    {
        User::factory()->create(['email' => self::EMAIL, 'google_id' => 'google-OTRA']);
        $this->google();

        $this->volverDeGoogle()->assertRedirect(url(self::DESTINO_ERROR));

        $this->assertDatabaseCount('users', 1);
        $this->assertSame('google-OTRA', User::sole()->google_id);
    }

    public function test_una_cuenta_suspendida_no_entra(): void
    {
        User::factory()->suspendido()->create(['email' => self::EMAIL, 'google_id' => 'google-111']);
        $this->google();

        $this->volverDeGoogle()->assertRedirect(url('/login?aviso=google-suspendida'));

        $this->assertDatabaseCount('refresh_tokens', 0);
    }

    public function test_si_el_usuario_cancela_en_google_vuelve_al_login(): void
    {
        $google = $this->google();

        $this->volverDeGoogle('error=access_denied&state=abc')->assertRedirect(url('/login?aviso=google-cancelado'));

        $this->assertSame([], $google->codigos);
    }

    public function test_sin_la_cookie_del_estado_no_entra(): void
    {
        $google = $this->google();

        $this->get('/api/auth/google/callback?state=abc&code=codigo')->assertRedirect(url(self::DESTINO_ERROR));

        $this->assertSame([], $google->codigos);
        $this->assertDatabaseCount('users', 0);
    }

    public function test_con_otro_estado_no_entra(): void
    {
        $google = $this->google();

        $this->volverDeGoogle('state=otro&code=codigo')->assertRedirect(url(self::DESTINO_ERROR));

        $this->assertSame([], $google->codigos);
    }

    public function test_sin_estado_en_la_url_no_entra(): void
    {
        $this->google();

        $this->volverDeGoogle('code=codigo')->assertRedirect(url(self::DESTINO_ERROR));
    }

    public function test_sin_codigo_no_entra(): void
    {
        $this->google();

        $this->volverDeGoogle('state=abc')->assertRedirect(url(self::DESTINO_ERROR));
    }

    public function test_si_google_rechaza_el_codigo_vuelve_al_login_con_un_aviso(): void
    {
        $this->google(falla: new CredencialesInvalidas('No pudimos verificar tu cuenta de Google.'));

        $this->volverDeGoogle()->assertRedirect(url(self::DESTINO_ERROR));

        $this->assertDatabaseCount('users', 0);
        $this->assertTrue($this->volverDeGoogle()->getCookie(self::COOKIE, false)->isCleared());
    }

    public function test_el_nombre_de_usuario_sale_del_correo_y_no_se_repite(): void
    {
        User::factory()->create(['nombre_usuario' => 'ana']);
        $this->google();

        $this->volverDeGoogle();

        $nombre = User::where('email', self::EMAIL)->sole()->nombre_usuario;
        $this->assertMatchesRegularExpression('/^ana\d{2,4}$/', $nombre);
    }

    public function test_el_nombre_de_usuario_es_valido_aunque_el_correo_traiga_caracteres_raros(): void
    {
        $this->google($this->cuenta(['email' => 'josé.peña+trabajo@gmail.com']));

        $this->volverDeGoogle();

        $this->assertSame('jose.penatrabajo', User::sole()->nombre_usuario);
    }

    public function test_si_del_correo_no_queda_un_nombre_usable_usa_usuario(): void
    {
        $this->google($this->cuenta(['email' => 'ñ@gmail.com']));

        $this->volverDeGoogle();

        $this->assertSame('usuario', User::sole()->nombre_usuario);
    }

    public function test_recorta_el_nombre_y_descarta_una_foto_demasiado_larga(): void
    {
        $this->google($this->cuenta(['nombre' => str_repeat('N', 120), 'fotoUrl' => 'https://x.test/'.str_repeat('f', 300)]));

        $this->volverDeGoogle();

        $usuario = User::sole();
        $this->assertSame(80, mb_strlen($usuario->nombre));
        $this->assertNull($usuario->foto_url);
    }

    public function test_deja_el_inicio_de_sesion_en_la_bitacora_con_el_metodo(): void
    {
        $this->google();

        $this->volverDeGoogle();

        $evento = EventoSistema::where('tipo', 'login.exitoso')->sole();
        $this->assertSame(User::sole()->id, $evento->user_id);
        $this->assertSame(['metodo' => 'google'], $evento->datos);
    }

    public function test_el_bloqueo_por_contrasena_no_afecta_a_google(): void
    {
        User::factory()->create(['email' => self::EMAIL]);
        for ($i = 0; $i < 5; $i++) {
            $this->postJson(self::RUTA_LOGIN, ['email' => self::EMAIL, 'password' => 'Incorrecta1']);
        }
        $this->postJson(self::RUTA_LOGIN, ['email' => self::EMAIL, 'password' => 'Parley123'])->assertStatus(429);
        $this->google();

        $this->sesionDelFragmento($this->volverDeGoogle());
    }
}
