<?php

namespace Tests\Feature;

use Tests\TestCase;

class PaginasAuthTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_muestra_el_inicio_de_sesion(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('Hola de nuevo.')
            ->assertSee('id="form-login"', false)
            ->assertSee('method="post"', false)
            ->assertSee('name="email"', false)
            ->assertSee('name="password"', false)
            ->assertSee(route('registro'), false);
    }

    public function test_muestra_el_registro_con_los_requisitos_de_la_clave(): void
    {
        $respuesta = $this->get('/registro')
            ->assertOk()
            ->assertSee('id="form-registro"', false)
            ->assertSee(route('login'), false);

        // Los nombres coinciden con los que espera la API
        foreach (['nombre', 'nombreUsuario', 'email', 'password'] as $campo) {
            $respuesta->assertSee("name=\"{$campo}\"", false);
        }

        foreach (['largo', 'mayuscula', 'numero'] as $regla) {
            $respuesta->assertSee("data-regla=\"{$regla}\"", false);
        }
    }
}
