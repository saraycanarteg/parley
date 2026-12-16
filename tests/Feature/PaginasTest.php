<?php

namespace Tests\Feature;

use Tests\TestCase;

class PaginasTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // Las pruebas no necesitan los assets compilados de Vite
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

        // Un rastro de cada componente base
        $respuesta->assertSee('bg-limon text-tinta', false)          // x-boton (círculo de la flecha)
            ->assertSee('data-error-de="clave_demo"', false)          // x-campo
            ->assertSee('<select', false)                             // x-select
            ->assertSee('type="radio"', false)                        // x-check
            ->assertSee('role="switch"', false)                       // x-interruptor
            ->assertSee('data-quitar-chip', false)                    // x-chip
            ->assertSee('rounded-tarjeta', false)                     // x-tarjeta
            ->assertSee('data-presencia', false)                      // x-avatar
            ->assertSee('aria-label="Me gusta"', false)               // x-boton-icono
            ->assertSee('<dialog', false)                             // x-modal
            ->assertSee('&lt;x-boton&gt;Guardar&lt;/x-boton&gt;', false); // el código se ve como texto
    }
}
