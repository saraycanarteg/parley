<?php

namespace Tests\Feature;

use App\Contracts\CerradorConexiones;
use App\Contracts\EmisorTokens;
use App\Events\ConversacionActualizada;
use App\Events\CuentaSuspendida;
use App\Models\Conversacion;
use App\Models\User;
use Illuminate\Broadcasting\BroadcastException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Si Reverb no responde al difundir, lo que se guardó queda guardado y la API responde bien: los
 * demás lo ven al recargar. La falla se reporta para revisarla.
 */
class AvisosSinReverbTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['jwt.secret' => Str::random(64)]);
        Exceptions::fake();

        $falla = fn () => throw new BroadcastException('Reverb no responde');
        Event::listen(ConversacionActualizada::class, $falla);
        Event::listen(CuentaSuspendida::class, $falla);
    }

    private function como(User $usuario): static
    {
        $this->app['auth']->forgetGuards();

        return $this->withToken($this->app->make(EmisorTokens::class)->emitirAcceso($usuario));
    }

    public function test_el_chat_se_crea_aunque_no_se_pueda_avisar(): void
    {
        $ana = User::factory()->create();
        $beto = User::factory()->create();

        $this->como($ana)->postJson('/api/conversaciones', ['usuarioId' => $beto->id])->assertCreated();

        $this->assertSame(1, Conversacion::count());
        Exceptions::assertReported(BroadcastException::class);
    }

    public function test_la_cuenta_se_suspende_aunque_no_se_pueda_avisar(): void
    {
        $this->app->instance(CerradorConexiones::class, new class implements CerradorConexiones
        {
            public function cerrarConexionesDe(int $usuarioId): void {}
        });
        $admin = User::factory()->administrador()->create();
        $dome = User::factory()->create();

        $this->como($admin)->postJson("/api/admin/usuarios/{$dome->id}/suspender")->assertOk();

        $this->assertTrue($dome->fresh()->estaSuspendido());
        Exceptions::assertReported(BroadcastException::class);
    }
}
