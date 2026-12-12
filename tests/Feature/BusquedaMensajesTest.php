<?php

namespace Tests\Feature;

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

class BusquedaMensajesTest extends TestCase
{
    use RefreshDatabase;

    private User $ana;

    private User $beto;

    private User $carla;

    private Conversacion $chat;

    protected function setUp(): void
    {
        parent::setUp();
        config(['jwt.secret' => Str::random(64)]);
        Event::fake([MensajeNuevo::class]);

        $this->ana = User::factory()->create(['nombre' => 'Ana']);
        $this->beto = User::factory()->create(['nombre' => 'Beto']);
        $this->carla = User::factory()->create(['nombre' => 'Carla']);
        $this->chat = Conversacion::factory()->individual($this->ana, $this->beto)->create();
    }

    private function enviar(User $emisor, string $contenido, ?Conversacion $conversacion = null): void
    {
        $this->app->make(Mensajeria::class)
            ->enviar($emisor, ($conversacion ?? $this->chat)->id, (string) Str::uuid(), $contenido);
    }

    private function buscar(User $usuario, string $q)
    {
        $this->app['auth']->forgetGuards();

        return $this->withToken($this->app->make(EmisorTokens::class)->emitirAcceso($usuario))
            ->getJson('/api/mensajes/buscar?'.http_build_query(['q' => $q]));
    }

    public function test_encuentra_por_la_raiz_de_la_palabra_y_resalta_la_coincidencia(): void
    {
        $this->enviar($this->beto, 'Mañana tenemos reunión del proyecto');
        $this->enviar($this->beto, 'Nada que ver');

        $this->buscar($this->ana, 'reuniones')
            ->assertOk()
            ->assertJsonCount(1, 'resultados')
            ->assertJsonPath('resultados.0.conversacionId', $this->chat->id)
            ->assertJsonPath('resultados.0.conversacionNombre', 'Beto')
            ->assertJsonPath('resultados.0.emisorNombre', 'Beto')
            ->assertJsonPath('resultados.0.seq', 1)
            ->assertJsonPath('resultados.0.fragmento', "Mañana tenemos \u{2}reunión\u{3} del proyecto");
    }

    public function test_los_mas_recientes_primero(): void
    {
        $this->travel(-1)->hours();
        $this->enviar($this->beto, 'Primer examen');
        $this->travelBack();
        $this->enviar($this->ana, 'Segundo examen');

        $respuesta = $this->buscar($this->ana, 'examen');

        $this->assertSame([2, 1], array_column($respuesta->json('resultados'), 'seq'));
    }

    public function test_solo_busca_en_los_chats_del_usuario(): void
    {
        $ajeno = Conversacion::factory()->individual($this->beto, $this->carla)->create();
        $this->enviar($this->beto, 'Secreto de Carla', $ajeno);

        $grupo = Conversacion::factory()->grupo($this->ana, $this->beto, $this->carla)->create(['nombre' => 'Equipo']);
        $this->enviar($this->beto, 'Secreto del grupo', $grupo);
        Participante::where(['conversacion_id' => $grupo->id, 'user_id' => $this->ana->id])->update(['salio_en' => now()]);

        $this->buscar($this->ana, 'secreto')->assertJsonCount(0, 'resultados');
        $this->buscar($this->carla, 'secreto')->assertJsonCount(2, 'resultados');
    }

    public function test_el_fragmento_no_lleva_html_y_quita_los_marcadores_ajenos(): void
    {
        $this->enviar($this->beto, "Ojo \u{2}con\u{3} esto: <script>alerta</script> importante");

        $fragmento = $this->buscar($this->ana, 'importante')->json('resultados.0.fragmento');

        $this->assertSame(1, substr_count($fragmento, "\u{2}"));
        $this->assertStringContainsString("\u{2}importante\u{3}", $fragmento);
        $this->assertStringNotContainsString('<script>', $fragmento);
    }

    public function test_usa_el_indice_gin(): void
    {
        $indice = DB::selectOne("SELECT indexdef FROM pg_indexes WHERE indexname = 'mensajes_contenido_busqueda'");

        $this->assertStringContainsString('gin', $indice->indexdef);
        $this->assertStringContainsString("to_tsvector('spanish'::regconfig, contenido)", $indice->indexdef);
    }

    public function test_valida_el_texto(): void
    {
        $this->buscar($this->ana, 'a')->assertUnprocessable()->assertJsonValidationErrors('q', 'errores');
        $this->buscar($this->ana, str_repeat('a', 101))->assertUnprocessable()->assertJsonValidationErrors('q', 'errores');
    }

    public function test_solo_palabras_vacias_no_encuentra_nada(): void
    {
        $this->enviar($this->beto, 'de la casa');

        $this->buscar($this->ana, 'de la')->assertOk()->assertJsonCount(0, 'resultados');
    }

    public function test_sin_token_responde_401(): void
    {
        $this->getJson('/api/mensajes/buscar?q=hola')->assertUnauthorized();
    }
}
