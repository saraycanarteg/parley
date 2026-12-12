<?php

namespace Tests\Feature;

use Tests\TestCase;

class PaginaChatsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_la_pantalla_de_chats_trae_la_lista_el_panel_y_el_compositor(): void
    {
        $this->get('/chats')
            ->assertOk()
            ->assertSee('id="pantalla-chats"', false)
            ->assertSee('data-lista-chats', false)
            ->assertSee('data-mensajes aria-live="polite"', false)
            ->assertSee('<label for="mensaje"', false)
            ->assertSee('maxlength="2000"', false)
            ->assertSee('data-escribiendo-en', false)
            ->assertSee('id="plantilla-ticks"', false);
    }

    public function test_tiene_boton_para_volver_a_la_lista_en_el_celular(): void
    {
        $this->get('/chats')->assertSee('aria-label="Volver a la lista"', false);
    }
}
