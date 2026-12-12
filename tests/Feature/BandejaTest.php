<?php

namespace Tests\Feature;

use App\Contracts\Bandeja;
use App\Contracts\EmisorTokens;
use App\Contracts\Mensajeria;
use App\Events\MensajeNuevo;
use App\Models\Conversacion;
use App\Models\Participante;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
use Tests\TestCase;

class BandejaTest extends TestCase
{
    use RefreshDatabase;

    private User $ana;

    private User $beto;

    private User $carla;

    protected function setUp(): void
    {
        parent::setUp();
        config(['jwt.secret' => Str::random(64)]);
        Event::fake([MensajeNuevo::class]);

        $this->ana = User::factory()->create(['nombre' => 'Ana']);
        $this->beto = User::factory()->create(['nombre' => 'Beto']);
        $this->carla = User::factory()->create(['nombre' => 'Carla']);
    }

    private function enviar(User $emisor, Conversacion $conversacion, string $contenido): void
    {
        $this->app->make(Mensajeria::class)->enviar($emisor, $conversacion->id, (string) Str::uuid(), $contenido);
    }

    private function bandeja(User $usuario)
    {
        // El guard recuerda al usuario de la petición anterior: se olvida para cambiar de usuario
        $this->app['auth']->forgetGuards();

        return $this->withToken($this->app->make(EmisorTokens::class)->emitirAcceso($usuario))->getJson('/api/conversaciones');
    }

    public function test_lista_los_chats_con_vista_previa_y_no_leidos(): void
    {
        $chat = Conversacion::factory()->individual($this->ana, $this->beto)->create();
        $this->enviar($this->beto, $chat, 'Hola, Ana');
        $this->enviar($this->beto, $chat, '¿Vienes hoy?');

        $this->bandeja($this->ana)
            ->assertOk()
            ->assertJsonCount(1, 'conversaciones')
            ->assertJsonPath('conversaciones.0.id', $chat->id)
            ->assertJsonPath('conversaciones.0.tipo', 'INDIVIDUAL')
            ->assertJsonPath('conversaciones.0.nombre', 'Beto')
            ->assertJsonPath('conversaciones.0.otroUsuario.id', $this->beto->id)
            ->assertJsonPath('conversaciones.0.otroUsuario.colorAvatar', $this->beto->color_avatar->value)
            ->assertJsonPath('conversaciones.0.ultimoSeq', 2)
            ->assertJsonPath('conversaciones.0.noLeidos', 2)
            ->assertJsonPath('conversaciones.0.ultimoMensaje.contenido', '¿Vienes hoy?')
            ->assertJsonPath('conversaciones.0.ultimoMensaje.emisorNombre', 'Beto')
            ->assertJsonPath('conversaciones.0.ultimoMensaje.seq', 2);

        // Para quien envió, el chat está al día y se llama como la otra persona
        $this->bandeja($this->beto)
            ->assertJsonPath('conversaciones.0.nombre', 'Ana')
            ->assertJsonPath('conversaciones.0.noLeidos', 0);
    }

    public function test_ordena_por_el_ultimo_mensaje(): void
    {
        $this->travel(-3)->hours();
        $viejo = Conversacion::factory()->individual($this->ana, $this->beto)->create();
        $grupo = Conversacion::factory()->grupo($this->ana, $this->beto, $this->carla)->create(['nombre' => 'Equipo']);
        $this->enviar($this->beto, $viejo, 'Antes');

        // Sin mensajes cuenta desde que se creó: queda entre los otros dos
        $this->travel(1)->hours();
        $sinMensajes = Conversacion::factory()->individual($this->ana, $this->carla)->create();

        $this->travelBack();
        $this->enviar($this->carla, $grupo, 'Ahora');

        $this->bandeja($this->ana)
            ->assertJsonPath('conversaciones.*.id', [$grupo->id, $sinMensajes->id, $viejo->id])
            ->assertJsonPath('conversaciones.0.nombre', 'Equipo')
            ->assertJsonPath('conversaciones.0.otroUsuario', null)
            ->assertJsonPath('conversaciones.1.ultimoMensaje', null);
    }

    public function test_no_muestra_chats_ajenos_ni_grupos_de_los_que_salio(): void
    {
        $ajeno = Conversacion::factory()->individual($this->beto, $this->carla)->create();
        $grupo = Conversacion::factory()->grupo($this->ana, $this->beto, $this->carla)->create();
        Participante::where(['conversacion_id' => $grupo->id, 'user_id' => $this->ana->id])->update(['salio_en' => now()]);

        $this->bandeja($this->ana)->assertOk()->assertJsonCount(0, 'conversaciones');
        $this->bandeja($this->beto)->assertJsonCount(2, 'conversaciones')->assertJsonFragment(['id' => $ajeno->id]);
    }

    public function test_usa_una_sola_consulta_sin_importar_cuantos_chats_haya(): void
    {
        foreach (range(1, 6) as $i) {
            $otro = User::factory()->create();
            $chat = Conversacion::factory()->individual($this->ana, $otro)->create();
            $this->enviar($otro, $chat, "Mensaje {$i}");
        }

        DB::enableQueryLog();
        $conversaciones = $this->app->make(Bandeja::class)->conversaciones($this->ana);

        $this->assertCount(6, $conversaciones);
        $this->assertCount(1, DB::getQueryLog());
    }

    public function test_la_vista_previa_se_recorta(): void
    {
        $chat = Conversacion::factory()->individual($this->ana, $this->beto)->create();
        $this->enviar($this->beto, $chat, str_repeat('a', 500));

        $this->assertSame(120, mb_strlen($this->bandeja($this->ana)->json('conversaciones.0.ultimoMensaje.contenido')));
    }

    public function test_sin_token_responde_401(): void
    {
        $this->getJson('/api/conversaciones')->assertUnauthorized();
    }
}
