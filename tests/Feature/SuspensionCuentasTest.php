<?php

namespace Tests\Feature;

use App\Contracts\CerradorConexiones;
use App\Contracts\EmisorTokens;
use App\Events\CuentaSuspendida;
use App\Exceptions\TiempoReal\PresenciaNoDisponible;
use App\Models\EventoSistema;
use App\Models\RefreshToken;
use App\Models\User;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\TestCase;

class SuspensionCuentasTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $dome;

    private object $cerrador;

    protected function setUp(): void
    {
        parent::setUp();
        config(['jwt.secret' => Str::random(64)]);
        Event::fake([CuentaSuspendida::class]);

        $this->admin = User::factory()->administrador()->create(['nombre' => 'Saray', 'nombre_usuario' => 'saray', 'email' => 'saray@parley.test']);
        $this->dome = User::factory()->create(['nombre' => 'Dome', 'nombre_usuario' => 'dome']);

        $this->cerrador = new class implements CerradorConexiones
        {
            public array $cerradas = [];

            public bool $fallar = false;

            public function cerrarConexionesDe(int $usuarioId): void
            {
                if ($this->fallar) {
                    throw new PresenciaNoDisponible(new RuntimeException('Reverb no responde'));
                }

                $this->cerradas[] = $usuarioId;
            }
        };
        $this->app->instance(CerradorConexiones::class, $this->cerrador);
    }

    private function como(User $usuario): static
    {
        $this->app['auth']->forgetGuards();

        return $this->withToken($this->app->make(EmisorTokens::class)->emitirAcceso($usuario));
    }

    private function token(User $usuario, bool $revocado = false): RefreshToken
    {
        return RefreshToken::create([
            'user_id' => $usuario->id,
            'token_hash' => hash('sha256', Str::random(40)),
            'expira_en' => now()->addDays(7),
            'revocado_en' => $revocado ? now()->subDay() : null,
        ]);
    }

    public function test_suspender_marca_la_cuenta_revoca_tokens_avisa_y_cierra_sus_websockets(): void
    {
        $vigente = $this->token($this->dome);
        $otro = $this->token($this->dome);

        $this->como($this->admin)->postJson("/api/admin/usuarios/{$this->dome->id}/suspender")
            ->assertOk()
            ->assertJson(['id' => $this->dome->id, 'nombreUsuario' => 'dome', 'rol' => 'USUARIO'])
            ->assertJsonPath('suspendidoEn', fn ($valor) => is_string($valor));

        $this->assertTrue($this->dome->fresh()->estaSuspendido());
        $this->assertNotNull($vigente->fresh()->revocado_en);
        $this->assertNotNull($otro->fresh()->revocado_en);

        Event::assertDispatched(CuentaSuspendida::class, function (CuentaSuspendida $e) {
            $sobre = $e->broadcastWith();

            return $e->broadcastOn() instanceof PrivateChannel
                && $e->broadcastOn()->name === 'private-usuario.'.$this->dome->id
                && $sobre['type'] === 'cuenta.suspendida'
                && $sobre['payload']['usuarioId'] === $this->dome->id;
        });
        $this->assertSame([$this->dome->id], $this->cerrador->cerradas);

        $evento = EventoSistema::where('tipo', 'cuenta.suspendida')->sole();
        $this->assertSame($this->admin->id, $evento->user_id);
        $this->assertSame(['usuarioId' => $this->dome->id, 'tokensRevocados' => 2], $evento->datos);
    }

    public function test_la_cuenta_suspendida_pierde_el_acceso_al_instante(): void
    {
        $tokenDome = $this->app->make(EmisorTokens::class)->emitirAcceso($this->dome);

        $this->como($this->admin)->postJson("/api/admin/usuarios/{$this->dome->id}/suspender")->assertOk();

        $this->app['auth']->forgetGuards();
        $this->withToken($tokenDome)->getJson('/api/conversaciones')->assertUnauthorized();

        $this->postJson('/api/auth/login', ['email' => $this->dome->email, 'password' => 'Parley123'])
            ->assertForbidden()
            ->assertJson(['codigo' => 'CUENTA_SUSPENDIDA']);
    }

    public function test_si_reverb_no_responde_la_suspension_igual_queda_y_se_anota(): void
    {
        $this->cerrador->fallar = true;

        $this->como($this->admin)->postJson("/api/admin/usuarios/{$this->dome->id}/suspender")->assertOk();

        $this->assertTrue($this->dome->fresh()->estaSuspendido());
        $error = EventoSistema::where('tipo', 'ws.cierre_fallido')->sole();
        $this->assertSame($this->dome->id, $error->user_id);
        $this->assertSame('Reverb no responde', $error->datos['motivo']);
    }

    public function test_suspender_dos_veces_no_repite_nada(): void
    {
        $this->como($this->admin)->postJson("/api/admin/usuarios/{$this->dome->id}/suspender")->assertOk();
        $this->como($this->admin)->postJson("/api/admin/usuarios/{$this->dome->id}/suspender")->assertOk();

        Event::assertDispatchedTimes(CuentaSuspendida::class, 1);
        $this->assertSame(1, EventoSistema::where('tipo', 'cuenta.suspendida')->count());
        $this->assertCount(1, $this->cerrador->cerradas);
    }

    public function test_no_se_suspende_a_si_mismo_ni_a_otro_administrador(): void
    {
        $otroAdmin = User::factory()->administrador()->create();

        $this->como($this->admin)->postJson("/api/admin/usuarios/{$this->admin->id}/suspender")
            ->assertUnprocessable()->assertJson(['codigo' => 'SUSPENDERSE_A_SI_MISMO']);
        $this->como($this->admin)->postJson("/api/admin/usuarios/{$otroAdmin->id}/suspender")
            ->assertUnprocessable()->assertJson(['codigo' => 'SUSPENDER_ADMINISTRADOR']);
        $this->como($this->admin)->postJson('/api/admin/usuarios/999999/suspender')
            ->assertNotFound()->assertJson(['codigo' => 'USUARIO_NO_ENCONTRADO']);

        $this->assertFalse($this->admin->fresh()->estaSuspendido());
        $this->assertFalse($otroAdmin->fresh()->estaSuspendido());
        Event::assertNotDispatched(CuentaSuspendida::class);
    }

    public function test_reactivar_devuelve_el_acceso(): void
    {
        $this->como($this->admin)->postJson("/api/admin/usuarios/{$this->dome->id}/suspender")->assertOk();

        $this->como($this->admin)->postJson("/api/admin/usuarios/{$this->dome->id}/reactivar")
            ->assertOk()
            ->assertJson(['id' => $this->dome->id, 'suspendidoEn' => null]);

        $this->assertFalse($this->dome->fresh()->estaSuspendido());
        $this->assertSame($this->admin->id, EventoSistema::where('tipo', 'cuenta.reactivada')->sole()->user_id);

        $this->como($this->dome)->getJson('/api/conversaciones')->assertOk();
    }

    public function test_reactivar_una_cuenta_activa_no_cambia_nada(): void
    {
        $this->como($this->admin)->postJson("/api/admin/usuarios/{$this->dome->id}/reactivar")->assertOk();

        $this->assertSame(0, EventoSistema::where('tipo', 'cuenta.reactivada')->count());
    }

    public function test_un_usuario_comun_no_suspende_ni_reactiva(): void
    {
        $this->como($this->dome)->postJson("/api/admin/usuarios/{$this->admin->id}/suspender")
            ->assertForbidden()->assertJson(['codigo' => 'ROL_INSUFICIENTE']);
        $this->como($this->dome)->postJson("/api/admin/usuarios/{$this->dome->id}/reactivar")->assertForbidden();

        $this->assertFalse($this->admin->fresh()->estaSuspendido());
    }

    public function test_lista_los_usuarios_paginados_y_filtra_por_texto(): void
    {
        User::factory()->count(25)->sequence(fn ($s) => [
            'nombre' => "Persona {$s->index}",
            'nombre_usuario' => "persona{$s->index}",
            'email' => "persona{$s->index}@parley.test",
        ])->create();

        $this->como($this->admin)->getJson('/api/admin/usuarios')
            ->assertOk()
            ->assertJson(['pagina' => 1, 'porPagina' => 20, 'total' => 27, 'ultimaPagina' => 2])
            ->assertJsonCount(20, 'usuarios')
            ->assertJsonStructure(['usuarios' => [['id', 'nombre', 'nombreUsuario', 'email', 'rol', 'colorAvatar', 'fotoUrl', 'suspendidoEn', 'ultimaConexion', 'creadoEn']]]);

        $this->como($this->admin)->getJson('/api/admin/usuarios?pagina=2')->assertJsonCount(7, 'usuarios');

        $this->como($this->admin)->getJson('/api/admin/usuarios?q=DOM')
            ->assertJson(['total' => 1])
            ->assertJsonPath('usuarios.0.id', $this->dome->id);

        $this->como($this->admin)->getJson('/api/admin/usuarios?q=%25')->assertJson(['total' => 0]);
    }

    public function test_filtra_por_sesion_activa_o_inactiva(): void
    {
        $danny = User::factory()->create(['nombre' => 'Danny']);
        $jean = User::factory()->create(['nombre' => 'Jeancarlo']);
        $nueva = User::factory()->create(['nombre' => 'Nueva']);

        $token = fn (User $u, array $datos) => RefreshToken::create([
            'user_id' => $u->id,
            'token_hash' => Str::random(64),
            'expira_en' => now()->addDays(7),
            ...$datos,
        ]);

        $token($this->admin, []);
        $token($this->dome, []);
        $token($this->dome, ['revocado_en' => now()]);
        $token($danny, ['revocado_en' => now()]);
        $token($jean, ['expira_en' => now()->subMinute()]);

        $ids = fn (string $consulta) => collect($this->como($this->admin)->getJson("/api/admin/usuarios{$consulta}")->assertOk()->json('usuarios'))->pluck('id')->sort()->values()->all();

        $this->assertSame(collect([$this->admin->id, $this->dome->id])->sort()->values()->all(), $ids('?sesion=activa'));
        $this->assertSame(collect([$danny->id, $jean->id, $nueva->id])->sort()->values()->all(), $ids('?sesion=inactiva'));
        $this->assertCount(5, $ids(''));
        $this->assertSame([$this->dome->id], $ids('?sesion=activa&q=dom'));

        $this->como($this->admin)->getJson('/api/admin/usuarios?sesion=otra')
            ->assertUnprocessable()
            ->assertJsonPath('errores.sesion.0', 'sesion debe ser activa o inactiva.');
    }

    public function test_un_usuario_comun_no_ve_la_lista(): void
    {
        $this->como($this->dome)->getJson('/api/admin/usuarios')->assertForbidden();
        $this->app['auth']->forgetGuards();
        $this->withoutToken()->getJson('/api/admin/usuarios')->assertUnauthorized();
    }
}
