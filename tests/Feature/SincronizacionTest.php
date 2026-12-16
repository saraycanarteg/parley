<?php

namespace Tests\Feature;

use App\Contracts\EmisorTokens;
use App\Models\Conversacion;
use App\Models\Mensaje;
use App\Models\Participante;
use App\Models\User;
use App\Services\SincronizacionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class SincronizacionTest extends TestCase
{
    use RefreshDatabase;

    private User $ana;

    private User $beto;

    protected function setUp(): void
    {
        parent::setUp();
        config(['jwt.secret' => Str::random(64)]);

        $this->ana = User::factory()->create();
        $this->beto = User::factory()->create();
    }

    private function chatConMensajes(int $cantidad, User ...$miembros): Conversacion
    {
        $chat = Conversacion::factory()->grupo(...($miembros ?: [$this->ana, $this->beto]))->create();

        $filas = [];
        for ($seq = 1; $seq <= $cantidad; $seq++) {
            $filas[] = [
                'conversacion_id' => $chat->id,
                'emisor_id' => $this->beto->id,
                'seq' => $seq,
                'client_message_id' => (string) Str::uuid(),
                'contenido' => "Mensaje {$seq}",
            ];
        }
        Mensaje::insert($filas);
        $chat->update(['ultimo_seq' => $cantidad]);

        return $chat;
    }

    /** @param  array<int, int>  $desde */
    private function sync(User $usuario, array $desde): TestResponse
    {
        $token = $this->app->make(EmisorTokens::class)->emitirAcceso($usuario);

        return $this->withToken($token)->getJson('/api/sync?'.http_build_query(['desde' => $desde]));
    }

    public function test_devuelve_lo_que_falta_de_cada_conversacion_en_orden(): void
    {
        $uno = $this->chatConMensajes(5);
        $dos = $this->chatConMensajes(3);

        $respuesta = $this->sync($this->ana, [$uno->id => 3, $dos->id => 0])->assertOk()->assertJson(['hayMas' => false]);

        $this->assertSame(
            [[$uno->id, 4], [$uno->id, 5], [$dos->id, 1], [$dos->id, 2], [$dos->id, 3]],
            array_map(fn ($m) => [$m['conversacionId'], $m['seq']], $respuesta->json('mensajes')),
        );
        $respuesta->assertJsonPath('mensajes.0.contenido', 'Mensaje 4')
            ->assertJsonPath('mensajes.0.emisorId', $this->beto->id)
            ->assertJsonStructure(['mensajes' => [['id', 'conversacionId', 'seq', 'emisorId', 'clientMessageId', 'contenido', 'creadoEn']]]);
    }

    public function test_si_esta_al_dia_no_devuelve_nada(): void
    {
        $chat = $this->chatConMensajes(4);

        $this->sync($this->ana, [$chat->id => 4])->assertOk()->assertExactJson(['mensajes' => [], 'hayMas' => false]);
    }

    public function test_devuelve_como_maximo_500_y_avisa_que_hay_mas(): void
    {
        $chat = $this->chatConMensajes(SincronizacionService::MAXIMO_MENSAJES + 20);

        $primera = $this->sync($this->ana, [$chat->id => 0])->assertOk()->assertJson(['hayMas' => true]);
        $this->assertCount(500, $primera->json('mensajes'));
        $this->assertSame(500, $primera->json('mensajes.499.seq'));

        $segunda = $this->sync($this->ana, [$chat->id => 500])->assertOk()->assertJson(['hayMas' => false]);
        $this->assertCount(20, $segunda->json('mensajes'));
    }

    public function test_no_entrega_mensajes_de_conversaciones_ajenas(): void
    {
        $ajena = $this->chatConMensajes(3, $this->beto, User::factory()->create());

        $this->sync($this->ana, [$ajena->id => 0])->assertOk()->assertJson(['mensajes' => []]);
    }

    public function test_quien_salio_del_grupo_ya_no_recibe_mensajes(): void
    {
        $chat = $this->chatConMensajes(3);
        Participante::where(['conversacion_id' => $chat->id, 'user_id' => $this->ana->id])->update(['salio_en' => now()]);

        $this->sync($this->ana, [$chat->id => 0])->assertOk()->assertJson(['mensajes' => []]);
    }

    public function test_valida_los_cursores(): void
    {
        $this->sync($this->ana, [])->assertUnprocessable()->assertJsonValidationErrors('desde', 'errores');
        $this->sync($this->ana, [5 => -1])->assertUnprocessable();
        $this->sync($this->ana, ['abc' => 1])->assertUnprocessable()->assertJsonValidationErrors('desde', 'errores');
        $this->sync($this->ana, array_fill_keys(range(1, 101), 0))->assertUnprocessable();
    }

    public function test_sin_token_responde_401(): void
    {
        $this->getJson('/api/sync?desde[1]=0')->assertUnauthorized();
    }
}
