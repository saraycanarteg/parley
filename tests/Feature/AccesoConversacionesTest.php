<?php

namespace Tests\Feature;

use App\Contracts\EmisorTokens;
use App\Models\Conversacion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Tests\TestCase;

class AccesoConversacionesTest extends TestCase
{
    use RefreshDatabase;

    private const SOCKET = '1234.5678';

    private User $ana;

    private User $beto;

    private User $caro;

    private User $intruso;

    private Conversacion $chat;

    private Conversacion $grupo;

    protected function setUp(): void
    {
        parent::setUp();
        config(['jwt.secret' => Str::random(64)]);

        // Igual que AutorizacionCanalesTest: el broadcaster "null" no revisa nada, así que se usa
        // reverb para que la autorización y la firma se hagan de verdad (sin conectarse a Reverb).
        config([
            'broadcasting.default' => 'reverb',
            'broadcasting.connections.reverb.key' => 'clave-prueba',
            'broadcasting.connections.reverb.secret' => 'secreto-prueba',
            'broadcasting.connections.reverb.app_id' => 'parley-prueba',
        ]);
        Broadcast::forgetDrivers();
        require base_path('routes/channels.php');

        $this->ana = User::factory()->create(['nombre' => 'Ana']);
        $this->beto = User::factory()->create(['nombre' => 'Beto']);
        $this->caro = User::factory()->create(['nombre' => 'Caro']);
        $this->intruso = User::factory()->create();

        $this->chat = Conversacion::factory()->individual($this->ana, $this->beto)->create();
        $this->grupo = Conversacion::factory()->grupo($this->ana, $this->beto, $this->caro)->create(['nombre' => 'Distribuidas']);
    }

    private function como(User $usuario): static
    {
        $this->app['auth']->forgetGuards();

        return $this->withToken($this->app->make(EmisorTokens::class)->emitirAcceso($usuario));
    }

    private function suscribir(User $usuario, string $canal)
    {
        return $this->como($usuario)->postJson('/api/broadcasting/auth', [
            'socket_id' => self::SOCKET,
            'channel_name' => $canal,
        ]);
    }

    private function salir(User $usuario, Conversacion $conversacion): void
    {
        $conversacion->participantes()->where('user_id', $usuario->id)->update(['salio_en' => now()]);
    }

    // ---- Política -------------------------------------------------------------------------------

    public function test_solo_los_participantes_activos_ven_la_conversacion(): void
    {
        $this->assertTrue(Gate::forUser($this->ana)->allows('ver', $this->chat));
        $this->assertTrue(Gate::forUser($this->beto)->allows('ver', $this->chat));
        $this->assertFalse(Gate::forUser($this->caro)->allows('ver', $this->chat));

        $this->salir($this->caro, $this->grupo);
        $this->assertFalse(Gate::forUser($this->caro)->allows('ver', $this->grupo));
        $this->assertSame('No participas en esta conversación.', Gate::forUser($this->caro)->inspect('ver', $this->grupo)->message());
    }

    public function test_solo_el_creador_activo_administra_el_grupo(): void
    {
        $this->assertTrue(Gate::forUser($this->ana)->allows('administrar', $this->grupo));
        $this->assertFalse(Gate::forUser($this->beto)->allows('administrar', $this->grupo));
        $this->assertFalse(Gate::forUser($this->intruso)->allows('administrar', $this->grupo));

        // Un chat individual no se administra, ni siquiera quien lo abrió
        $this->assertFalse(Gate::forUser($this->ana)->allows('administrar', $this->chat));

        $this->salir($this->ana, $this->grupo);
        $this->assertFalse(Gate::forUser($this->ana)->allows('administrar', $this->grupo));
    }

    // ---- GET /api/conversaciones/{id} ---------------------------------------------------------------

    public function test_un_participante_ve_el_grupo_con_sus_miembros(): void
    {
        $this->como($this->beto)->getJson('/api/conversaciones/'.$this->grupo->id)
            ->assertOk()
            ->assertJson([
                'id' => $this->grupo->id,
                'tipo' => 'GRUPO',
                'nombre' => 'Distribuidas',
                'creadorId' => $this->ana->id,
                'participantes' => [['id' => $this->ana->id, 'esCreador' => true], ['id' => $this->beto->id], ['id' => $this->caro->id]],
            ]);
    }

    public function test_en_el_chat_individual_el_nombre_es_el_de_la_otra_persona(): void
    {
        $this->como($this->beto)->getJson('/api/conversaciones/'.$this->chat->id)
            ->assertOk()
            ->assertJson(['nombre' => 'Ana', 'otroUsuario' => ['id' => $this->ana->id]]);
    }

    public function test_quien_no_participa_recibe_403_y_si_no_existe_404(): void
    {
        $this->como($this->intruso)->getJson('/api/conversaciones/'.$this->grupo->id)
            ->assertForbidden()
            ->assertJson(['codigo' => 'NO_ES_PARTICIPANTE', 'mensaje' => 'No participas en esta conversación.'])
            ->assertJsonMissingPath('participantes');

        $this->como($this->ana)->getJson('/api/conversaciones/999999')
            ->assertNotFound()
            ->assertJson(['codigo' => 'CONVERSACION_NO_ENCONTRADA']);
    }

    public function test_quien_salio_del_grupo_ya_no_lo_ve(): void
    {
        $this->salir($this->caro, $this->grupo);

        $this->como($this->caro)->getJson('/api/conversaciones/'.$this->grupo->id)->assertForbidden();
        $this->como($this->ana)->getJson('/api/conversaciones/'.$this->grupo->id)->assertOk()->assertJsonCount(2, 'participantes');
    }

    // ---- Canales de Reverb ----------------------------------------------------------------------

    public function test_cada_uno_se_suscribe_solo_a_su_canal_personal(): void
    {
        $this->suscribir($this->ana, 'private-usuario.'.$this->ana->id)->assertOk()->assertJsonStructure(['auth']);
        $this->suscribir($this->ana, 'private-usuario.'.$this->beto->id)->assertForbidden();
    }

    public function test_el_canal_de_la_conversacion_es_solo_para_sus_participantes(): void
    {
        $this->suscribir($this->beto, 'private-conversacion.'.$this->chat->id)->assertOk()->assertJsonStructure(['auth']);
        $this->suscribir($this->caro, 'private-conversacion.'.$this->grupo->id)->assertOk();

        $this->suscribir($this->intruso, 'private-conversacion.'.$this->chat->id)->assertForbidden();
        $this->suscribir($this->caro, 'private-conversacion.'.$this->chat->id)->assertForbidden();
    }

    public function test_quien_salio_no_vuelve_a_suscribirse_y_una_conversacion_inexistente_da_403(): void
    {
        $this->salir($this->caro, $this->grupo);

        $this->suscribir($this->caro, 'private-conversacion.'.$this->grupo->id)->assertForbidden();
        $this->suscribir($this->ana, 'private-conversacion.999999')->assertForbidden();
    }

    public function test_un_id_que_no_es_numero_responde_403_y_no_500(): void
    {
        foreach (['private-usuario.abc', 'private-conversacion.abc', 'private-conversacion.1.5', 'private-conversacion.'.str_repeat('9', 25)] as $canal) {
            $this->suscribir($this->ana, $canal)->assertForbidden();
        }
    }

    public function test_sin_token_no_hay_suscripcion(): void
    {
        $this->postJson('/api/broadcasting/auth', [
            'socket_id' => self::SOCKET,
            'channel_name' => 'private-usuario.'.$this->ana->id,
        ])->assertUnauthorized();
    }
}
