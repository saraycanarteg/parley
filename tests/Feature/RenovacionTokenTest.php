<?php

namespace Tests\Feature;

use App\Models\RefreshToken;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class RenovacionTokenTest extends TestCase
{
    use RefreshDatabase;

    private const EMAIL = 'ana@parley.test';

    private const RUTA_LOGOUT = '/api/auth/logout';

    protected function setUp(): void
    {
        parent::setUp();
        config(['jwt.secret' => Str::random(64)]);
    }

    /** Inicia sesión y devuelve la respuesta completa del login. */
    private function sesion(?User $usuario = null): array
    {
        $usuario ??= User::factory()->create(['email' => self::EMAIL]);

        return $this->postJson('/api/auth/login', ['email' => $usuario->email, 'password' => 'Parley123'])->json();
    }

    private function renovar(string $tokenRefresco)
    {
        return $this->postJson('/api/auth/refresh', ['tokenRefresco' => $tokenRefresco]);
    }

    public function test_entrega_un_token_de_acceso_y_uno_de_refresco_nuevos(): void
    {
        $inicial = $this->sesion();

        $nueva = $this->renovar($inicial['tokenRefresco'])
            ->assertOk()
            ->assertJson(['tipo' => 'Bearer', 'expiraEn' => 900, 'usuario' => ['id' => $inicial['usuario']['id']]])
            ->assertJsonStructure(['tokenAcceso', 'tokenRefresco'])
            ->json();

        $this->assertNotSame($inicial['tokenRefresco'], $nueva['tokenRefresco']);
        $this->assertDatabaseCount('refresh_tokens', 2);
    }

    public function test_el_token_de_acceso_nuevo_sirve_en_la_api(): void
    {
        $nueva = $this->renovar($this->sesion()['tokenRefresco'])->json();

        $this->withToken($nueva['tokenAcceso'])->getJson('/api/usuarios?q=an')->assertOk();
    }

    public function test_el_token_de_refresco_cambia_en_cada_uso(): void
    {
        $inicial = $this->sesion();

        $segundo = $this->renovar($inicial['tokenRefresco'])->json('tokenRefresco');
        $tercero = $this->renovar($segundo)->assertOk()->json('tokenRefresco');

        $this->assertCount(3, array_unique([$inicial['tokenRefresco'], $segundo, $tercero]));
    }

    public function test_el_token_usado_queda_revocado_y_apunta_al_que_lo_reemplazo(): void
    {
        $inicial = $this->sesion();
        $nuevo = $this->renovar($inicial['tokenRefresco'])->json('tokenRefresco');

        $usado = RefreshToken::where('token_hash', hash('sha256', $inicial['tokenRefresco']))->sole();
        $vigente = RefreshToken::where('token_hash', hash('sha256', $nuevo))->sole();

        $this->assertNotNull($usado->revocado_en);
        $this->assertSame($vigente->id, $usado->reemplazado_por_id);
        $this->assertNull($vigente->revocado_en);
    }

    public function test_del_token_nuevo_solo_se_guarda_el_hash_y_dura_siete_dias(): void
    {
        $this->freezeSecond();
        $inicial = $this->sesion();

        $this->travel(1)->hours();
        $nuevo = $this->withHeader('User-Agent', 'Navegador')->renovar($inicial['tokenRefresco'])->json('tokenRefresco');

        $guardado = RefreshToken::where('token_hash', hash('sha256', $nuevo))->sole();
        $this->assertDatabaseMissing('refresh_tokens', ['token_hash' => $nuevo]);
        $this->assertTrue($guardado->expira_en->equalTo(now()->addDays(7)));
        $this->assertSame('Navegador', $guardado->user_agent);
    }

    public function test_un_token_ya_usado_no_se_puede_volver_a_usar(): void
    {
        $inicial = $this->sesion();
        $this->renovar($inicial['tokenRefresco'])->assertOk();

        $this->renovar($inicial['tokenRefresco'])
            ->assertUnauthorized()
            ->assertJson(['mensaje' => 'La sesión venció. Inicia sesión otra vez.']);
    }

    public function test_rechaza_un_token_que_no_existe(): void
    {
        $this->renovar(Str::random(64))->assertUnauthorized();
    }

    public function test_rechaza_un_token_vencido(): void
    {
        $inicial = $this->sesion();

        $this->travel(7)->days();
        $this->travel(1)->second();

        $this->renovar($inicial['tokenRefresco'])->assertUnauthorized();
    }

    public function test_un_token_a_punto_de_vencer_todavia_sirve(): void
    {
        $inicial = $this->sesion();

        $this->travel(6)->days();

        $this->renovar($inicial['tokenRefresco'])->assertOk();
    }

    public function test_una_cuenta_suspendida_no_renueva_y_pierde_el_token(): void
    {
        $usuario = User::factory()->create(['email' => self::EMAIL]);
        $inicial = $this->sesion($usuario);
        $usuario->forceFill(['suspendido_en' => now()])->save();

        $this->renovar($inicial['tokenRefresco'])
            ->assertForbidden()
            ->assertJson(['mensaje' => 'La cuenta está suspendida.']);

        $this->assertNotNull(RefreshToken::sole()->revocado_en);
        $this->assertDatabaseCount('refresh_tokens', 1);
    }

    public function test_el_token_de_otra_persona_no_renueva_mi_sesion(): void
    {
        $ana = $this->sesion();
        $beto = $this->sesion(User::factory()->create(['email' => 'beto@parley.test']));

        $nueva = $this->renovar($beto['tokenRefresco'])->json();

        $this->assertSame($beto['usuario']['id'], $nueva['usuario']['id']);
        $this->assertNotSame($ana['usuario']['id'], $nueva['usuario']['id']);
    }

    public function test_pide_el_token_de_refresco(): void
    {
        $this->postJson('/api/auth/refresh', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('tokenRefresco', 'errores');
    }

    public function test_no_acepta_el_token_de_acceso_como_si_fuera_de_refresco(): void
    {
        $this->renovar($this->sesion()['tokenAcceso'])->assertUnauthorized();
    }

    public function test_cerrar_sesion_revoca_el_token_de_refresco(): void
    {
        $inicial = $this->sesion();

        $this->postJson(self::RUTA_LOGOUT, ['tokenRefresco' => $inicial['tokenRefresco']])->assertNoContent();

        $this->assertNotNull(RefreshToken::sole()->revocado_en);
        $this->renovar($inicial['tokenRefresco'])->assertUnauthorized();
    }

    public function test_cerrar_sesion_solo_revoca_ese_dispositivo(): void
    {
        $usuario = User::factory()->create(['email' => self::EMAIL]);
        $celular = $this->sesion($usuario);
        $laptop = $this->sesion($usuario);

        $this->postJson(self::RUTA_LOGOUT, ['tokenRefresco' => $celular['tokenRefresco']])->assertNoContent();

        $this->renovar($laptop['tokenRefresco'])->assertOk();
    }

    public function test_cerrar_sesion_dos_veces_o_con_un_token_desconocido_no_falla(): void
    {
        $inicial = $this->sesion();

        $this->postJson(self::RUTA_LOGOUT, ['tokenRefresco' => $inicial['tokenRefresco']])->assertNoContent();
        $this->postJson(self::RUTA_LOGOUT, ['tokenRefresco' => $inicial['tokenRefresco']])->assertNoContent();
        $this->postJson(self::RUTA_LOGOUT, ['tokenRefresco' => Str::random(64)])->assertNoContent();
    }

    public function test_cerrar_sesion_pide_el_token_de_refresco(): void
    {
        $this->postJson(self::RUTA_LOGOUT, [])->assertUnprocessable()->assertJsonValidationErrors('tokenRefresco', 'errores');
    }
}
