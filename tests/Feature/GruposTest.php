<?php

namespace Tests\Feature;

use App\Contracts\ConversacionRepositorio;
use App\Contracts\EmisorTokens;
use App\Events\ConversacionActualizada;
use App\Models\Conversacion;
use App\Models\Participante;
use App\Models\User;
use App\Repositories\ConversacionRepositorioEloquent;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
use Tests\Support\FalloSimulado;
use Tests\TestCase;

class GruposTest extends TestCase
{
    use RefreshDatabase;

    private User $ana;

    private User $beto;

    private User $caro;

    protected function setUp(): void
    {
        parent::setUp();
        config(['jwt.secret' => Str::random(64)]);
        Event::fake([ConversacionActualizada::class]);

        $this->ana = User::factory()->create(['nombre' => 'Ana']);
        $this->beto = User::factory()->create(['nombre' => 'Beto']);
        $this->caro = User::factory()->create(['nombre' => 'Caro']);
    }

    private function crear(User $creador, array $datos)
    {
        $this->app['auth']->forgetGuards();

        return $this->withToken($this->app->make(EmisorTokens::class)->emitirAcceso($creador))
            ->postJson('/api/grupos', $datos);
    }

    public function test_crea_el_grupo_con_el_creador_y_los_participantes(): void
    {
        $respuesta = $this->crear($this->ana, ['nombre' => 'Distribuidas', 'participantes' => [$this->beto->id, $this->caro->id]])
            ->assertCreated()
            ->assertJson([
                'tipo' => 'GRUPO',
                'nombre' => 'Distribuidas',
                'creadorId' => $this->ana->id,
                'otroUsuario' => null,
                'participantes' => [
                    ['id' => $this->ana->id, 'esCreador' => true],
                    ['id' => $this->beto->id, 'esCreador' => false],
                    ['id' => $this->caro->id, 'esCreador' => false],
                ],
            ]);

        $grupo = Conversacion::sole();
        $this->assertSame($grupo->id, $respuesta->json('id'));
        $this->assertNull($grupo->clave_individual);
        $this->assertSame(3, Participante::where('conversacion_id', $grupo->id)->whereNull('salio_en')->count());
    }

    public function test_si_el_creador_se_incluye_no_se_repite(): void
    {
        $this->crear($this->ana, ['nombre' => 'G', 'participantes' => [$this->ana->id, $this->beto->id, $this->caro->id]])
            ->assertCreated()
            ->assertJsonCount(3, 'participantes');
    }

    public function test_pide_3_personas_o_mas_contando_al_creador(): void
    {
        $this->crear($this->ana, ['nombre' => 'G', 'participantes' => [$this->beto->id]])
            ->assertUnprocessable()->assertJsonValidationErrors('participantes', 'errores');

        $this->crear($this->ana, ['nombre' => 'G', 'participantes' => [$this->ana->id, $this->beto->id]])
            ->assertUnprocessable()->assertJson(['codigo' => 'PARTICIPANTES_INSUFICIENTES']);

        $this->assertSame(0, Conversacion::count());
    }

    public function test_el_nombre_es_obligatorio_y_de_80_caracteres_como_maximo(): void
    {
        $participantes = [$this->beto->id, $this->caro->id];

        $this->crear($this->ana, ['participantes' => $participantes])
            ->assertUnprocessable()->assertJson(['mensaje' => 'Ponle un nombre al grupo.']);
        $this->crear($this->ana, ['nombre' => '   ', 'participantes' => $participantes])
            ->assertUnprocessable()->assertJsonValidationErrors('nombre', 'errores');
        $this->crear($this->ana, ['nombre' => str_repeat('a', 81), 'participantes' => $participantes])
            ->assertUnprocessable()->assertJsonValidationErrors('nombre', 'errores');
    }

    public function test_rechaza_ids_repetidos_o_que_no_son_numeros(): void
    {
        $this->crear($this->ana, ['nombre' => 'G', 'participantes' => [$this->beto->id, $this->beto->id]])
            ->assertUnprocessable()->assertJsonValidationErrors('participantes.1', 'errores');
        $this->crear($this->ana, ['nombre' => 'G', 'participantes' => ['beto', $this->caro->id]])
            ->assertUnprocessable()->assertJsonValidationErrors('participantes.0', 'errores');
    }

    public function test_un_grupo_tiene_hasta_100_miembros_contando_al_creador(): void
    {
        $otros = User::factory()->count(99)->create()->pluck('id')->all();

        $this->crear($this->ana, ['nombre' => 'G', 'participantes' => [...$otros, $this->beto->id]])
            ->assertUnprocessable()
            ->assertJson(['mensaje' => 'Un grupo puede tener hasta 100 personas: tú y 99 más.']);
        $this->assertSame(0, Conversacion::count());

        $this->crear($this->ana, ['nombre' => 'G', 'participantes' => $otros])
            ->assertCreated()
            ->assertJsonCount(100, 'participantes');
    }

    public function test_todos_tienen_que_existir_y_estar_activos(): void
    {
        $suspendido = User::factory()->suspendido()->create();

        $this->crear($this->ana, ['nombre' => 'G', 'participantes' => [$this->beto->id, 999999]])
            ->assertNotFound()->assertJson(['codigo' => 'USUARIO_NO_DISPONIBLE']);
        $this->crear($this->ana, ['nombre' => 'G', 'participantes' => [$this->beto->id, $suspendido->id]])
            ->assertNotFound()->assertJson(['codigo' => 'USUARIO_NO_DISPONIBLE']);

        $this->assertSame(0, Conversacion::count());
    }

    public function test_si_falla_al_guardar_los_participantes_no_queda_nada(): void
    {
        // Fallo simulado en medio de la transacción (RNF-06): el grupo ya se insertó y debe revertirse
        $this->app->bind(ConversacionRepositorio::class, fn () => new class extends ConversacionRepositorioEloquent
        {
            public function agregarParticipantes(int $conversacionId, array $usuarioIds): void
            {
                parent::agregarParticipantes($conversacionId, array_slice($usuarioIds, 0, 1));

                throw new FalloSimulado('La base de datos se cayó a mitad del grupo');
            }
        });

        $this->crear($this->ana, ['nombre' => 'G', 'participantes' => [$this->beto->id, $this->caro->id]])
            ->assertStatus(500)
            ->assertJson(['codigo' => 'ERROR_INTERNO']);

        $this->assertSame(0, Conversacion::count());
        $this->assertSame(0, Participante::count());
        Event::assertNotDispatched(ConversacionActualizada::class);
    }

    public function test_avisa_a_todos_los_miembros_despues_de_guardar(): void
    {
        $id = $this->crear($this->ana, ['nombre' => 'G', 'participantes' => [$this->beto->id, $this->caro->id]])->json('id');

        Event::assertDispatched(ConversacionActualizada::class, function (ConversacionActualizada $e) use ($id) {
            $canales = array_map(fn (PrivateChannel $c) => $c->name, $e->broadcastOn());

            return $e->conversacionId === $id
                && $e->motivo === ConversacionActualizada::CREADA
                && $e->usuarioIds === [$this->beto->id, $this->caro->id]
                && $canales === ['private-usuario.'.$this->ana->id, 'private-usuario.'.$this->beto->id, 'private-usuario.'.$this->caro->id];
        });
    }

    public function test_el_grupo_aparece_en_la_lista_de_cada_miembro(): void
    {
        $id = $this->crear($this->ana, ['nombre' => 'Distribuidas', 'participantes' => [$this->beto->id, $this->caro->id]])->json('id');

        $this->app['auth']->forgetGuards();
        $this->withToken($this->app->make(EmisorTokens::class)->emitirAcceso($this->caro))
            ->getJson('/api/conversaciones')
            ->assertJsonPath('conversaciones.0.id', $id)
            ->assertJsonPath('conversaciones.0.nombre', 'Distribuidas');
    }
}
