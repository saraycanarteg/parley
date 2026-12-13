<?php

namespace Tests\Feature;

use App\Contracts\ConversacionRepositorio;
use App\Contracts\EmisorTokens;
use App\Events\ConversacionActualizada;
use App\Models\Conversacion;
use App\Models\EventoSistema;
use App\Models\Mensaje;
use App\Models\Participante;
use App\Models\User;
use App\Repositories\ConversacionRepositorioEloquent;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
use Tests\TestCase;

class ParticipantesGrupoTest extends TestCase
{
    use RefreshDatabase;

    private User $ana;

    private User $beto;

    private User $caro;

    private User $dani;

    private Conversacion $grupo;

    protected function setUp(): void
    {
        parent::setUp();
        config(['jwt.secret' => Str::random(64)]);
        Event::fake([ConversacionActualizada::class]);

        $this->ana = User::factory()->create(['nombre' => 'Ana']);
        $this->beto = User::factory()->create(['nombre' => 'Beto']);
        $this->caro = User::factory()->create(['nombre' => 'Caro']);
        $this->dani = User::factory()->create(['nombre' => 'Dani']);

        // Ana es la creadora
        $this->grupo = Conversacion::factory()->grupo($this->ana, $this->beto, $this->caro)->create(['nombre' => 'Distribuidas']);
    }

    private function como(User $usuario): static
    {
        $this->app['auth']->forgetGuards();

        return $this->withToken($this->app->make(EmisorTokens::class)->emitirAcceso($usuario));
    }

    private function agregar(User $quien, array $ids, ?int $grupoId = null)
    {
        return $this->como($quien)->postJson('/api/grupos/'.($grupoId ?? $this->grupo->id).'/participantes', ['usuarioIds' => $ids]);
    }

    private function retirar(User $quien, mixed $id)
    {
        return $this->como($quien)->deleteJson('/api/grupos/'.$this->grupo->id.'/participantes', ['usuarioId' => $id]);
    }

    private function salir(User $quien, ?int $grupoId = null)
    {
        return $this->como($quien)->postJson('/api/grupos/'.($grupoId ?? $this->grupo->id).'/salir');
    }

    private function activos(): array
    {
        return Participante::where('conversacion_id', $this->grupo->id)->whereNull('salio_en')->orderBy('user_id')->pluck('user_id')->all();
    }

    private function canales(ConversacionActualizada $evento): array
    {
        return array_map(fn (PrivateChannel $c) => $c->name, $evento->broadcastOn());
    }

    // ---- Agregar --------------------------------------------------------------------------------

    public function test_el_creador_agrega_personas_y_se_avisa_a_todos(): void
    {
        // unido_en de los otros es el now() de PostgreSQL, que redondea al segundo: sin esto
        // Dani podría quedar antes en el mismo segundo
        $this->travel(1)->minute();

        $this->agregar($this->ana, [$this->dani->id])
            ->assertOk()
            ->assertJsonCount(4, 'participantes')
            ->assertJsonPath('participantes.3.id', $this->dani->id);

        $this->assertSame([$this->ana->id, $this->beto->id, $this->caro->id, $this->dani->id], $this->activos());

        Event::assertDispatched(ConversacionActualizada::class, fn (ConversacionActualizada $e) => $e->motivo === ConversacionActualizada::PARTICIPANTES_AGREGADOS
            && $e->usuarioIds === [$this->dani->id]
            && in_array('private-usuario.'.$this->dani->id, $this->canales($e), true)
            && in_array('private-usuario.'.$this->beto->id, $this->canales($e), true));

        $this->assertSame([$this->dani->id], EventoSistema::where('tipo', 'grupo.participantes_agregados')->sole()->datos['usuarioIds']);
    }

    public function test_quien_entra_empieza_con_los_mensajes_viejos_como_leidos(): void
    {
        $this->grupo->forceFill(['ultimo_seq' => 12])->save();

        $this->agregar($this->ana, [$this->dani->id])->assertOk();

        $fila = Participante::where('conversacion_id', $this->grupo->id)->where('user_id', $this->dani->id)->sole();
        $this->assertSame(12, $fila->entregado_hasta_seq);
        $this->assertSame(12, $fila->leido_hasta_seq);
        $this->assertSame(0, $fila->no_leidos);
    }

    public function test_quien_ya_estaba_no_se_duplica_ni_se_avisa(): void
    {
        $this->agregar($this->ana, [$this->beto->id, $this->ana->id])->assertOk()->assertJsonCount(3, 'participantes');

        $this->assertSame(3, Participante::where('conversacion_id', $this->grupo->id)->count());
        Event::assertNotDispatched(ConversacionActualizada::class);
    }

    public function test_quien_habia_salido_vuelve_con_la_misma_fila(): void
    {
        $this->retirar($this->ana, $this->caro->id)->assertOk();
        $this->agregar($this->ana, [$this->caro->id])->assertOk()->assertJsonCount(3, 'participantes');

        $this->assertSame(1, Participante::where('conversacion_id', $this->grupo->id)->where('user_id', $this->caro->id)->count());
        $this->assertContains($this->caro->id, $this->activos());
    }

    public function test_el_grupo_no_pasa_de_100_miembros(): void
    {
        // Ana, Beto, Caro y 96 más: quedan 99, cabe uno
        $otros = User::factory()->count(96)->create()->pluck('id')->all();
        $this->agregar($this->ana, $otros)->assertOk()->assertJsonCount(99, 'participantes');

        $this->agregar($this->ana, [$this->dani->id, User::factory()->create()->id])
            ->assertUnprocessable()
            ->assertJson(['codigo' => 'GRUPO_LLENO', 'mensaje' => 'Un grupo tiene hasta 100 miembros: puedes agregar 1 más.']);
        $this->assertNotContains($this->dani->id, $this->activos());

        // Quien ya está no ocupa lugar nuevo
        $this->agregar($this->ana, [$this->beto->id, $this->dani->id])->assertOk()->assertJsonCount(100, 'participantes');

        $this->agregar($this->ana, [User::factory()->create()->id])
            ->assertUnprocessable()
            ->assertJson(['mensaje' => 'El grupo ya tiene 100 miembros, el máximo.']);
    }

    public function test_solo_el_creador_agrega(): void
    {
        $this->agregar($this->beto, [$this->dani->id])
            ->assertForbidden()
            ->assertJson(['codigo' => 'ACCESO_DENEGADO', 'mensaje' => 'Solo quien creó el grupo puede agregar o retirar personas.']);

        $this->agregar($this->dani, [$this->dani->id])->assertForbidden()->assertJson(['codigo' => 'NO_ES_PARTICIPANTE']);

        $this->assertNotContains($this->dani->id, $this->activos());
    }

    public function test_las_personas_tienen_que_existir_y_estar_activas(): void
    {
        $suspendido = User::factory()->suspendido()->create();

        $this->agregar($this->ana, [$suspendido->id])->assertNotFound()->assertJson(['codigo' => 'USUARIO_NO_DISPONIBLE']);
        $this->agregar($this->ana, [999999])->assertNotFound();
        $this->agregar($this->ana, [])->assertUnprocessable()->assertJsonValidationErrors('usuarioIds', 'errores');
    }

    // ---- Retirar --------------------------------------------------------------------------------

    public function test_el_creador_retira_a_alguien_y_tambien_se_le_avisa_a_el(): void
    {
        $this->retirar($this->ana, $this->caro->id)->assertOk()->assertJsonCount(2, 'participantes');

        $this->assertSame([$this->ana->id, $this->beto->id], $this->activos());

        Event::assertDispatched(ConversacionActualizada::class, fn (ConversacionActualizada $e) => $e->motivo === ConversacionActualizada::PARTICIPANTE_RETIRADO
            && $e->usuarioIds === [$this->caro->id]
            && $this->canales($e) === ['private-usuario.'.$this->ana->id, 'private-usuario.'.$this->beto->id, 'private-usuario.'.$this->caro->id]);
    }

    public function test_quien_fue_retirado_pierde_el_acceso(): void
    {
        $this->retirar($this->ana, $this->caro->id)->assertOk();

        $this->como($this->caro)->getJson('/api/conversaciones/'.$this->grupo->id)->assertForbidden();
        $this->como($this->caro)->postJson('/api/conversaciones/'.$this->grupo->id.'/mensajes', [
            'clientMessageId' => (string) Str::uuid(),
            'contenido' => 'sigo aquí?',
        ])->assertForbidden();

        $this->assertSame(0, Mensaje::count());
        $this->como($this->caro)->getJson('/api/conversaciones')->assertJsonCount(0, 'conversaciones');
    }

    public function test_si_otra_pestana_ya_lo_saco_no_se_sale_dos_veces(): void
    {
        // Entre la revisión de acceso y el UPDATE, otra pestaña ya marcó la salida
        $this->app->bind(ConversacionRepositorio::class, fn () => new class extends ConversacionRepositorioEloquent
        {
            public function marcarSalida(int $conversacionId, int $usuarioId): bool
            {
                return false;
            }
        });

        $this->salir($this->beto)->assertForbidden()->assertJson(['codigo' => 'NO_ES_PARTICIPANTE']);

        $this->assertSame(0, EventoSistema::where('tipo', 'grupo.salida')->count());
        Event::assertNotDispatched(ConversacionActualizada::class);
    }

    public function test_solo_el_creador_retira_y_no_a_si_mismo(): void
    {
        $this->retirar($this->beto, $this->caro->id)->assertForbidden();
        $this->retirar($this->ana, $this->ana->id)->assertUnprocessable()->assertJson(['codigo' => 'RETIRARSE_A_SI_MISMO']);
        $this->retirar($this->ana, $this->dani->id)->assertNotFound()->assertJson(['codigo' => 'NO_ES_MIEMBRO']);
        $this->retirar($this->ana, null)->assertUnprocessable()->assertJsonValidationErrors('usuarioId', 'errores');

        $this->assertCount(3, $this->activos());
    }

    // ---- Salir ----------------------------------------------------------------------------------

    public function test_un_miembro_sale_del_grupo(): void
    {
        $this->salir($this->beto)->assertNoContent();

        $this->assertSame([$this->ana->id, $this->caro->id], $this->activos());
        $this->assertSame($this->ana->id, $this->grupo->fresh()->creador_id);

        Event::assertDispatched(ConversacionActualizada::class, fn (ConversacionActualizada $e) => $e->motivo === ConversacionActualizada::PARTICIPANTE_SALIO
            && in_array('private-usuario.'.$this->beto->id, $this->canales($e), true));
        $this->assertSame($this->beto->id, EventoSistema::where('tipo', 'grupo.salida')->sole()->user_id);
    }

    public function test_si_sale_el_creador_el_grupo_pasa_al_miembro_mas_antiguo(): void
    {
        Participante::where('user_id', $this->caro->id)->update(['unido_en' => now()->subDay()]);

        $this->salir($this->ana)->assertNoContent();

        $this->assertSame($this->caro->id, $this->grupo->fresh()->creador_id);
        $this->assertSame($this->caro->id, EventoSistema::where('tipo', 'grupo.salida')->sole()->datos['nuevoCreadorId']);

        // El nuevo creador ya puede administrar
        $this->agregar($this->caro, [$this->dani->id])->assertOk();
    }

    public function test_quien_no_esta_no_puede_salir_y_no_se_sale_dos_veces(): void
    {
        $this->salir($this->dani)->assertForbidden();

        $this->salir($this->beto)->assertNoContent();
        $this->salir($this->beto)->assertForbidden();
    }

    public function test_de_un_chat_individual_no_se_sale_ni_se_administra(): void
    {
        $chat = Conversacion::factory()->individual($this->ana, $this->beto)->create();

        $this->salir($this->ana, $chat->id)->assertUnprocessable()->assertJson(['codigo' => 'NO_ES_GRUPO']);
        $this->agregar($this->ana, [$this->caro->id], $chat->id)->assertUnprocessable()->assertJson(['codigo' => 'NO_ES_GRUPO']);

        // Alguien de fuera no se entera de que es un chat individual
        $this->salir($this->dani, $chat->id)->assertForbidden();
        $this->salir($this->ana, 999999)->assertNotFound();
    }
}
