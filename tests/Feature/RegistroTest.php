<?php

namespace Tests\Feature;

use App\Contracts\UsuarioRepositorio;
use App\Models\User;
use Exception;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Mockery\MockInterface;
use Tests\TestCase;

class RegistroTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, string> */
    private function datos(array $cambios = []): array
    {
        return array_merge([
            'nombre' => 'Ana Pérez',
            'nombreUsuario' => 'ana.perez',
            'email' => 'ana@parley.test',
            'password' => 'Segura123',
        ], $cambios);
    }

    public function test_crea_la_cuenta_y_responde_201_sin_la_clave(): void
    {
        $this->postJson('/api/auth/registro', $this->datos())
            ->assertCreated()
            ->assertJson([
                'nombre' => 'Ana Pérez',
                'nombreUsuario' => 'ana.perez',
                'email' => 'ana@parley.test',
                'rol' => 'USUARIO',
                'colorAvatar' => 'limon',
            ])
            ->assertJsonMissingPath('password');

        $usuario = User::where('email', 'ana@parley.test')->firstOrFail();
        $this->assertSame('bcrypt', Hash::info($usuario->password)['algoName']);
        $this->assertTrue(Hash::check('Segura123', $usuario->password));
    }

    public function test_guarda_el_correo_y_el_usuario_en_minusculas(): void
    {
        $this->postJson('/api/auth/registro', $this->datos([
            'nombreUsuario' => 'Ana.Perez',
            'email' => 'Ana@Parley.Test',
        ]))->assertCreated();

        $this->assertDatabaseHas('users', ['nombre_usuario' => 'ana.perez', 'email' => 'ana@parley.test']);
    }

    public function test_no_permite_elegir_el_rol(): void
    {
        $this->postJson('/api/auth/registro', $this->datos(['rol' => 'ADMINISTRADOR']))
            ->assertCreated()
            ->assertJson(['rol' => 'USUARIO']);
    }

    public function test_exige_la_politica_de_contrasena(): void
    {
        foreach (['Ab1' => 'corta', 'segura123' => 'sin mayúscula', 'SeguraAbc' => 'sin número', str_repeat('Aa1', 30) => 'demasiado larga'] as $clave => $caso) {
            $this->postJson('/api/auth/registro', $this->datos(['password' => $clave]))
                ->assertUnprocessable()
                ->assertJsonValidationErrors('password', 'errores');
        }

        $this->assertDatabaseCount('users', 0);
    }

    public function test_valida_los_campos_obligatorios(): void
    {
        $this->postJson('/api/auth/registro', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['nombre', 'nombreUsuario', 'email', 'password'], 'errores');
    }

    public function test_rechaza_un_nombre_de_usuario_con_espacios(): void
    {
        $this->postJson('/api/auth/registro', $this->datos(['nombreUsuario' => 'ana perez']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('nombreUsuario', 'errores');
    }

    public function test_responde_409_si_el_correo_ya_existe(): void
    {
        User::factory()->create(['email' => 'ana@parley.test']);

        $this->postJson('/api/auth/registro', $this->datos(['email' => 'ANA@parley.test']))
            ->assertConflict()
            ->assertJson(['mensaje' => 'El correo ya está registrado.']);
    }

    public function test_responde_409_si_el_nombre_de_usuario_ya_existe(): void
    {
        User::factory()->create(['nombre_usuario' => 'ana.perez']);

        $this->postJson('/api/auth/registro', $this->datos())
            ->assertConflict()
            ->assertJson(['mensaje' => 'El nombre de usuario ya está en uso.']);
    }

    public function test_responde_409_si_otra_peticion_gana_la_carrera(): void
    {
        $this->mock(UsuarioRepositorio::class, function (MockInterface $repositorio) {
            $repositorio->shouldReceive('existeEmail', 'existeNombreUsuario')->andReturn(false);
            $repositorio->shouldReceive('crear')
                ->andThrow(new UniqueConstraintViolationException('pgsql', 'insert into users', [], new Exception('duplicado')));
        });

        $this->postJson('/api/auth/registro', $this->datos())->assertConflict();
    }
}
