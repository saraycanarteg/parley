<?php

namespace Tests\Feature;

use App\Contracts\EmisorTokens;
use App\Models\Conversacion;
use App\Models\Mensaje;
use App\Models\Participante;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class HistorialTest extends TestCase
{
    use RefreshDatabase;

    private User $ana;

    private User $beto;

    private Conversacion $chat;

    protected function setUp(): void
    {
        parent::setUp();
        config(['jwt.secret' => Str::random(64)]);

        $this->ana = User::factory()->create(['nombre' => 'Ana']);
        $this->beto = User::factory()->create(['nombre' => 'Beto']);
        $this->chat = Conversacion::factory()->individual($this->ana, $this->beto)->create();
    }

    /** Crea $cantidad mensajes seguidos (seq 1..n) alternando el emisor. */
    private function llenar(int $cantidad): void
    {
        foreach (range(1, $cantidad) as $seq) {
            Mensaje::create([
                'conversacion_id' => $this->chat->id,
                'emisor_id' => $seq % 2 ? $this->ana->id : $this->beto->id,
                'seq' => $seq,
                'client_message_id' => (string) Str::uuid(),
                'contenido' => "Mensaje {$seq}",
            ]);
        }

        $this->chat->update(['ultimo_seq' => $cantidad]);
    }

    private function historial(User $usuario, ?int $antesDeSeq = null, ?int $conversacionId = null)
    {
        $this->app['auth']->forgetGuards();
        $consulta = $antesDeSeq === null ? '' : '?antesDeSeq='.$antesDeSeq;

        return $this->withToken($this->app->make(EmisorTokens::class)->emitirAcceso($usuario))
            ->getJson('/api/conversaciones/'.($conversacionId ?? $this->chat->id).'/mensajes'.$consulta);
    }

    public function test_la_primera_pagina_trae_los_ultimos_50_en_orden(): void
    {
        $this->llenar(120);

        $respuesta = $this->historial($this->ana)->assertOk()->assertJsonPath('hayMas', true);

        $this->assertSame(range(71, 120), array_column($respuesta->json('mensajes'), 'seq'));
        $respuesta->assertJsonPath('mensajes.49.contenido', 'Mensaje 120');
    }

    public function test_antes_de_seq_trae_la_pagina_anterior_hasta_el_primero(): void
    {
        $this->llenar(120);

        $segunda = $this->historial($this->ana, antesDeSeq: 71)->assertJsonPath('hayMas', true);
        $this->assertSame(range(21, 70), array_column($segunda->json('mensajes'), 'seq'));

        $tercera = $this->historial($this->ana, antesDeSeq: 21)->assertJsonPath('hayMas', false);
        $this->assertSame(range(1, 20), array_column($tercera->json('mensajes'), 'seq'));
    }

    public function test_exactamente_50_mensajes_no_deja_pagina_vacia(): void
    {
        $this->llenar(50);

        $this->historial($this->ana)->assertJsonCount(50, 'mensajes')->assertJsonPath('hayMas', false);
    }

    public function test_un_chat_sin_mensajes_devuelve_lista_vacia(): void
    {
        $this->historial($this->ana)->assertOk()->assertExactJson([
            'mensajes' => [],
            'hayMas' => false,
            'participantes' => $this->historial($this->ana)->json('participantes'),
        ]);
    }

    public function test_trae_los_participantes_con_sus_cursores(): void
    {
        $this->llenar(5);
        Participante::where(['conversacion_id' => $this->chat->id, 'user_id' => $this->beto->id])
            ->update(['entregado_hasta_seq' => 5, 'leido_hasta_seq' => 3]);

        $this->historial($this->ana)
            ->assertJsonCount(2, 'participantes')
            ->assertJsonFragment([
                'usuarioId' => $this->beto->id,
                'nombre' => 'Beto',
                'colorAvatar' => $this->beto->color_avatar->value,
                'entregadoHastaSeq' => 5,
                'leidoHastaSeq' => 3,
            ]);
    }

    public function test_solo_los_participantes_ven_el_historial(): void
    {
        $this->historial(User::factory()->create())->assertForbidden();
        $this->historial($this->ana, conversacionId: 999999)->assertNotFound();
    }

    public function test_valida_antes_de_seq(): void
    {
        $this->historial($this->ana, antesDeSeq: 0)->assertUnprocessable()->assertJsonValidationErrors('antesDeSeq', 'errores');
    }
}
