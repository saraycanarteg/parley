<?php

namespace Tests\Feature;

use Tests\TestCase;

class PaginaConversacionesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_la_lista_de_chats_tiene_el_boton_de_nueva_conversacion(): void
    {
        $this->get('/chats')
            ->assertOk()
            ->assertSee('data-abrir-modal="nueva-conversacion"', false)
            ->assertSee('aria-label="Nueva conversación"', false);
    }

    public function test_el_modal_trae_el_buscador_el_nombre_del_grupo_y_los_chips(): void
    {
        $this->get('/chats')
            ->assertSee('<dialog', false)
            ->assertSee('id="nueva-conversacion"', false)
            ->assertSee('data-modo="chat"', false)
            ->assertSee('data-modo="grupo"', false)
            ->assertSee('<label for="buscar-personas"', false)
            ->assertSee('<label for="nombre-grupo"', false)
            ->assertSee('maxlength="80"', false)
            ->assertSee('data-seleccionados', false)
            ->assertSee('data-crear-grupo', false);
    }

    public function test_trae_el_panel_de_informacion_del_grupo(): void
    {
        $this->get('/chats')
            ->assertSee('id="info-grupo"', false)
            ->assertSee('data-info-miembros', false)
            ->assertSee('<label for="agregar-personas"', false)
            ->assertSee('data-salir-grupo', false)
            ->assertSee('id="plantilla-boton-info-grupo"', false)
            ->assertSee('aria-label="Información del grupo"', false);
    }
}
