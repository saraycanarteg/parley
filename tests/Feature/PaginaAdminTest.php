<?php

namespace Tests\Feature;

use Tests\TestCase;

class PaginaAdminTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_la_pantalla_trae_usuarios_y_bitacora(): void
    {
        $this->get('/admin')
            ->assertOk()
            ->assertSee('id="pantalla-admin"', false)
            ->assertSee('<label for="q"', false)
            ->assertSee('data-usuarios', false)
            ->assertSee('data-filtros-bitacora', false)
            ->assertSee('<label for="nivel"', false)
            ->assertSee('<label for="desde"', false)
            ->assertSee('data-eventos', false)
            ->assertSee('data-mas-eventos', false);
    }

    public function test_trae_el_filtro_de_sesion_con_todos_por_defecto(): void
    {
        $this->get('/admin')
            ->assertSee('<label for="sesion"', false)
            ->assertSee('<option value="" selected>Todos</option>', false)
            ->assertSee('<option value="activa" >Sesión activa</option>', false)
            ->assertSee('<option value="inactiva" >Sesión inactiva</option>', false);
    }

    public function test_trae_el_interruptor_de_la_guia_para_cada_usuario(): void
    {
        $this->get('/admin')
            ->assertSee('id="plantilla-interruptor"', false)
            ->assertSee('role="switch"', false);
    }

    public function test_la_lista_de_chats_trae_el_enlace_para_administradores(): void
    {
        $this->get('/chats')
            ->assertSee('id="plantilla-enlace-admin"', false)
            ->assertSee('href="'.route('admin').'"', false);
    }
}
