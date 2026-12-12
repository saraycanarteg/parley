<?php

namespace Tests\Feature;

use App\Contracts\ProveedorGoogle;
use App\Exceptions\Auth\CredencialesInvalidas;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use Laravel\Socialite\Facades\Socialite;
use Tests\TestCase;

/** El adaptador real de Google, con las respuestas de Google simuladas: no sale a internet. */
class GoogleSocialiteTest extends TestCase
{
    private const EMAIL = 'ana@gmail.com';

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.google' => [
            'client_id' => 'cliente-123',
            'client_secret' => 'secreto-456',
            'redirect' => 'https://localhost/api/auth/google/callback',
        ]]);
    }

    /** @param  list<Response>  $respuestas */
    private function responder(array $respuestas): void
    {
        // Socialite reutiliza el mismo proveedor, así que el adaptador usa este cliente
        Socialite::driver('google')->setHttpClient(new Client(['handler' => HandlerStack::create(new MockHandler($respuestas))]));
    }

    private function respuestaJson(array $datos, int $estado = 200): Response
    {
        return new Response($estado, ['Content-Type' => 'application/json'], json_encode($datos));
    }

    public function test_la_url_de_autorizacion_lleva_lo_que_google_necesita(): void
    {
        $url = $this->app->make(ProveedorGoogle::class)->urlDeAutorizacion('estado-abc');

        $this->assertStringStartsWith('https://accounts.google.com/o/oauth2/auth?', $url);
        parse_str(parse_url($url, PHP_URL_QUERY), $consulta);
        $this->assertSame('cliente-123', $consulta['client_id']);
        $this->assertSame('https://localhost/api/auth/google/callback', $consulta['redirect_uri']);
        $this->assertSame('code', $consulta['response_type']);
        $this->assertSame('openid profile email', $consulta['scope']);
        $this->assertSame('estado-abc', $consulta['state']);
        $this->assertSame('select_account', $consulta['prompt']);
    }

    public function test_cambia_el_codigo_por_los_datos_de_la_cuenta(): void
    {
        $this->responder([
            $this->respuestaJson(['access_token' => 'token-de-acceso']),
            $this->respuestaJson(['sub' => '1122', 'name' => 'Ana Pérez', 'email' => 'Ana@Gmail.com', 'email_verified' => true, 'picture' => 'https://foto.test/a']),
        ]);

        $cuenta = $this->app->make(ProveedorGoogle::class)->cuentaConCodigo('codigo');

        $this->assertSame('1122', $cuenta->id);
        $this->assertSame(self::EMAIL, $cuenta->email);
        $this->assertTrue($cuenta->emailVerificado);
        $this->assertSame('Ana Pérez', $cuenta->nombre);
        $this->assertSame('https://foto.test/a', $cuenta->fotoUrl);
    }

    public function test_sin_email_verified_no_da_el_correo_por_verificado(): void
    {
        $this->responder([
            $this->respuestaJson(['access_token' => 'token-de-acceso']),
            $this->respuestaJson(['sub' => '1122', 'email' => self::EMAIL]),
        ]);

        $cuenta = $this->app->make(ProveedorGoogle::class)->cuentaConCodigo('codigo');

        $this->assertFalse($cuenta->emailVerificado);
        $this->assertSame(self::EMAIL, $cuenta->nombre);
        $this->assertNull($cuenta->fotoUrl);
    }

    public function test_si_google_rechaza_el_codigo_lanza_credenciales_invalidas(): void
    {
        $this->responder([$this->respuestaJson(['error' => 'invalid_grant'], 400)]);

        $this->expectException(CredencialesInvalidas::class);
        $this->expectExceptionMessage('No pudimos verificar tu cuenta de Google.');

        $this->app->make(ProveedorGoogle::class)->cuentaConCodigo('codigo-usado');
    }

    public function test_si_falla_la_consulta_de_los_datos_tambien(): void
    {
        $this->responder([
            $this->respuestaJson(['access_token' => 'token-de-acceso']),
            $this->respuestaJson(['error' => 'invalid_token'], 401),
        ]);

        $this->expectException(CredencialesInvalidas::class);

        $this->app->make(ProveedorGoogle::class)->cuentaConCodigo('codigo');
    }
}
