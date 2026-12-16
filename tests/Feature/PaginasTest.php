<?php

namespace Tests\Feature;

use Tests\TestCase;

class PaginasTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_la_portada_se_muestra(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Hablemos,', false)
            ->assertSee(route('estilo'), false);
    }

    public function test_la_guia_de_estilo_muestra_todos_los_componentes(): void
    {
        $respuesta = $this->get('/estilo')->assertOk();

        $respuesta->assertSee('bg-limon text-tinta', false)
            ->assertSee('data-error-de="clave_demo"', false)
            ->assertSee('<select', false)
            ->assertSee('type="radio"', false)
            ->assertSee('role="switch"', false)
            ->assertSee('data-quitar-chip', false)
            ->assertSee('rounded-tarjeta', false)
            ->assertSee('data-presencia', false)
            ->assertSee('aria-label="Me gusta"', false)
            ->assertSee('<dialog', false)
            ->assertSee('&lt;x-boton&gt;Guardar&lt;/x-boton&gt;', false);
    }
}
