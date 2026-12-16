<?php

namespace Tests\Feature;

use App\Contracts\EmisorTokens;
use App\Events\EstadoMensaje;
use App\Models\Conversacion;
use App\Models\Participante;
use App\Models\User;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
use Tests\TestCase;

class EstadosTest extends TestCase
{
    use RefreshDatabase;

    private User $ana;

    private User $beto;

    private Conversacion $chat;

    protected function setUp(): void
    {
        parent::setUp();
        config(['jwt.secret' => Str::random(64)]);
        Event::fake([EstadoMensaje::class]);

        $this->ana = User::factory()->create();
        $this->beto = User::factory()->create();
        $this->chat = Conversacion::factory()->individual($this->ana, $this->beto)->create(['ultimo_seq' => 10]);
        $this->cursor($this->beto)->update(['no_leidos' => 4]);
    }

    private function como(User $usuario): static
    {
        return $this->withToken($this->app->make(EmisorTokens::class)->emitirAcceso($usuario));
    }

    private function cursor(User $usuario): Participante
    {
        return Participante::where(['conversacion_id' => $this->chat->id, 'user_id' => $usuario->id])->sole();
    }

    private function marcar(User $usuario, string $tipo, mixed $hastaSeq, ?int $conversacionId = null)
    {
        return $this->como($usuario)->postJson(
            '/api/conversaciones/'.($conversacionId ?? $this->chat->id).'/'.$tipo,
            ['hastaSeq' => $hastaSeq],
        );
    }

    public function test_entregado_avanza_solo_el_cursor_de_entregado(): void
    {
        $this->marcar($this->beto, 'entregado', 7)
            ->assertOk()
            ->assertExactJson(['conversacionId' => $this->chat->id, 'entregadoHastaSeq' => 7, 'leidoHastaSeq' => 0]);

        $cursor = $this->cursor($this->beto);
        $this->assertSame(7, $cursor->entregado_hasta_seq);
        $this->assertSame(0, $cursor->leido_hasta_seq);
        $this->assertSame(4, $cursor->no_leidos);
    }

    public function test_leido_avanza_los_dos_cursores_y_deja_no_leidos_en_cero(): void
    {
        $this->marcar($this->beto, 'leido', 10)
            ->assertOk()
            ->assertExactJson(['conversacionId' => $this->chat->id, 'entregadoHastaSeq' => 10, 'leidoHastaSeq' => 10]);

        $this->assertSame(0, $this->cursor($this->beto)->no_leidos);
    }

    public function test_difunde_mensaje_estado_a_los_participantes(): void
    {
        $this->marcar($this->beto, 'leido', 6)->assertOk();

        Event::assertDispatched(EstadoMensaje::class, function (EstadoMensaje $evento) {
            $sobre = $evento->broadcastWith();
            $canales = array_map(fn (PrivateChannel $c) => $c->name, $evento->broadcastOn());

            return $sobre['type'] === 'mensaje.estado'
                && $sobre['payload'] === [
                    'conversacionId' => $this->chat->id,
                    'usuarioId' => $this->beto->id,
                    'entregadoHastaSeq' => 6,
                    'leidoHastaSeq' => 6,
                ]
                && $canales === ['private-usuario.'.$this->ana->id, 'private-usuario.'.$this->beto->id];
        });
    }

    public function test_los_cursores_nunca_retroceden_ni_se_difunde_sin_cambios(): void
    {
        $this->marcar($this->beto, 'leido', 8)->assertOk();
        $this->marcar($this->beto, 'leido', 3)->assertOk()->assertJson(['leidoHastaSeq' => 8]);
        $this->marcar($this->beto, 'entregado', 5)->assertOk()->assertJson(['entregadoHastaSeq' => 8]);

        $this->assertSame(8, $this->cursor($this->beto)->leido_hasta_seq);
        Event::assertDispatchedTimes(EstadoMensaje::class, 1);
    }

    public function test_no_se_marca_mas_alla_del_ultimo_mensaje(): void
    {
        $this->marcar($this->beto, 'leido', 999)->assertOk()->assertJson(['leidoHastaSeq' => 10]);
    }

    public function test_quien_no_participa_recibe_403(): void
    {
        $this->marcar(User::factory()->create(), 'leido', 1)->assertForbidden();
        Event::assertNotDispatched(EstadoMensaje::class);
    }

    public function test_quien_salio_del_grupo_recibe_403(): void
    {
        $this->cursor($this->beto)->update(['salio_en' => now()]);

        $this->marcar($this->beto, 'entregado', 1)->assertForbidden();
    }

    public function test_una_conversacion_que_no_existe_da_404(): void
    {
        $this->marcar($this->beto, 'leido', 1, conversacionId: 999999)->assertNotFound();
    }

    public function test_valida_hasta_seq(): void
    {
        $this->marcar($this->beto, 'leido', null)->assertUnprocessable()->assertJsonValidationErrors('hastaSeq', 'errores');
        $this->marcar($this->beto, 'leido', 0)->assertUnprocessable()->assertJsonValidationErrors('hastaSeq', 'errores');
        $this->marcar($this->beto, 'leido', 'tres')->assertUnprocessable()->assertJsonValidationErrors('hastaSeq', 'errores');
    }

    public function test_sin_token_responde_401(): void
    {
        $this->postJson("/api/conversaciones/{$this->chat->id}/leido", ['hastaSeq' => 1])->assertUnauthorized();
    }
}
