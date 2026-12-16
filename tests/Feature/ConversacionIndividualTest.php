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
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
use Tests\TestCase;

class ConversacionIndividualTest extends TestCase
{
    use RefreshDatabase;

    private User $ana;

    private User $beto;

    protected function setUp(): void
    {
        parent::setUp();
        config(['jwt.secret' => Str::random(64)]);
        Event::fake([ConversacionActualizada::class]);

        $this->ana = User::factory()->create(['nombre' => 'Ana']);
        $this->beto = User::factory()->create(['nombre' => 'Beto']);
    }

    private function abrir(User $usuario, mixed $otroId)
    {
        $this->app['auth']->forgetGuards();

        return $this->withToken($this->app->make(EmisorTokens::class)->emitirAcceso($usuario))
            ->postJson('/api/conversaciones', ['usuarioId' => $otroId]);
    }

    public function test_crea_el_chat_con_sus_dos_participantes_y_responde_201(): void
    {
        $respuesta = $this->abrir($this->ana, $this->beto->id)
            ->assertCreated()
            ->assertJson([
                'tipo' => 'INDIVIDUAL',
                'nombre' => 'Beto',
                'creadorId' => $this->ana->id,
                'otroUsuario' => ['id' => $this->beto->id, 'nombre' => 'Beto'],
                'ultimoSeq' => 0,
            ])
            ->assertJsonCount(2, 'participantes')
            ->assertJsonStructure(['participantes' => [['id', 'nombre', 'nombreUsuario', 'colorAvatar', 'fotoUrl', 'esCreador', 'unidoEn']], 'creadaEn']);

        $conversacion = Conversacion::sole();
        $this->assertSame($conversacion->id, $respuesta->json('id'));
        $this->assertSame(Conversacion::claveIndividual($this->ana->id, $this->beto->id), $conversacion->clave_individual);
        $this->assertEqualsCanonicalizing([$this->ana->id, $this->beto->id], Participante::pluck('user_id')->all());
    }

    public function test_si_ya_existe_devuelve_el_mismo_con_200_desde_cualquiera_de_los_dos(): void
    {
        $id = $this->abrir($this->ana, $this->beto->id)->assertCreated()->json('id');

        $this->abrir($this->ana, $this->beto->id)->assertOk()->assertJson(['id' => $id]);
        $this->abrir($this->beto, $this->ana->id)->assertOk()->assertJson(['id' => $id, 'nombre' => 'Ana']);

        $this->assertSame(1, Conversacion::count());
        $this->assertSame(2, Participante::count());
    }

    public function test_si_dos_lo_crean_a_la_vez_queda_uno_solo(): void
    {
        // La primera petición no lo ve (todavía no existe) y al crear choca con el que ganó la carrera
        $ganador = Conversacion::factory()->individual($this->beto, $this->ana)->create();

        $this->app->bind(ConversacionRepositorio::class, fn () => new class($ganador) extends ConversacionRepositorioEloquent
        {
            private bool $primeraVez = true;

            public function __construct(private readonly Conversacion $ganador) {}

            public function buscarPorClave(string $clave): ?Conversacion
            {
                if ($this->primeraVez) {
                    $this->primeraVez = false;

                    return null;
                }

                return parent::buscarPorClave($clave);
            }
        });

        $this->abrir($this->ana, $this->beto->id)->assertOk()->assertJson(['id' => $ganador->id]);
        $this->assertSame(1, Conversacion::count());
        Event::assertNotDispatched(ConversacionActualizada::class);
    }

    public function test_la_restriccion_unica_impide_duplicar_el_chat(): void
    {
        Conversacion::factory()->individual($this->ana, $this->beto)->create();

        $this->expectException(UniqueConstraintViolationException::class);
        $this->app->make(ConversacionRepositorio::class)->crearIndividual($this->beto->id, $this->ana->id);
    }

    public function test_avisa_a_los_dos_por_su_canal_personal(): void
    {
        $id = $this->abrir($this->ana, $this->beto->id)->json('id');

        Event::assertDispatched(ConversacionActualizada::class, function (ConversacionActualizada $e) use ($id) {
            $canales = array_map(fn (PrivateChannel $c) => $c->name, $e->broadcastOn());

            return $e->conversacionId === $id
                && $e->motivo === ConversacionActualizada::CREADA
                && $canales === ['private-usuario.'.$this->ana->id, 'private-usuario.'.$this->beto->id]
                && $e->broadcastWith()['type'] === 'conversacion.actualizada'
                && $e->broadcastWith()['payload']['conversacionId'] === $id;
        });
    }

    public function test_no_se_puede_abrir_un_chat_con_uno_mismo(): void
    {
        $this->abrir($this->ana, $this->ana->id)->assertUnprocessable()->assertJson(['codigo' => 'CHAT_CONSIGO_MISMO']);
        $this->assertSame(0, Conversacion::count());
    }

    public function test_la_otra_persona_tiene_que_existir_y_estar_activa(): void
    {
        $suspendido = User::factory()->suspendido()->create();

        $this->abrir($this->ana, 999999)->assertNotFound()->assertJson(['codigo' => 'USUARIO_NO_DISPONIBLE']);
        $this->abrir($this->ana, $suspendido->id)->assertNotFound()->assertJson(['codigo' => 'USUARIO_NO_DISPONIBLE']);
        $this->assertSame(0, Conversacion::count());
    }

    public function test_valida_el_usuario_id(): void
    {
        $this->abrir($this->ana, null)->assertUnprocessable()->assertJsonValidationErrors('usuarioId', 'errores');
        $this->abrir($this->ana, 'dos')->assertUnprocessable()->assertJsonValidationErrors('usuarioId', 'errores');
    }

    public function test_sin_token_responde_401(): void
    {
        $this->postJson('/api/conversaciones', ['usuarioId' => $this->beto->id])->assertUnauthorized();
    }

    public function test_aparece_en_la_lista_de_chats_de_los_dos(): void
    {
        $id = $this->abrir($this->ana, $this->beto->id)->json('id');

        $this->app['auth']->forgetGuards();
        $this->withToken($this->app->make(EmisorTokens::class)->emitirAcceso($this->beto))
            ->getJson('/api/conversaciones')
            ->assertOk()
            ->assertJsonPath('conversaciones.0.id', $id)
            ->assertJsonPath('conversaciones.0.nombre', 'Ana');
    }
}
