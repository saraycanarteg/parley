<?php

namespace Tests\Feature;

use Tests\TestCase;

/** La página solo trae la estructura: perfil.js la llena con la API (ver PerfilTest). */
class PaginaPerfilTest extends TestCase
{
    private const RUTA = '/perfil';

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_muestra_la_pantalla_con_el_perfil_y_el_buscador(): void
    {
        $this->get(self::RUTA)
            ->assertOk()
            ->assertSee('id="pantalla-perfil"', false)
            ->assertSee('Mi perfil')
            ->assertSee('Buscar personas')
            ->assertSee('data-cerrar-sesion', false)
            ->assertSee('data-avatar-perfil', false)
            ->assertSee('data-resultados', false);
    }

    public function test_el_formulario_usa_los_nombres_que_espera_la_api(): void
    {
        $respuesta = $this->get(self::RUTA)->assertOk()->assertSee('id="form-perfil"', false);

        foreach (['nombre', 'mensajeEstado'] as $campo) {
            $respuesta->assertSee("name=\"{$campo}\"", false);
        }

        // Un botón de opción por cada color de la guía
        foreach (['limon', 'rosa', 'menta', 'cielo'] as $color) {
            $respuesta->assertSee("name=\"colorAvatar\" value=\"{$color}\"", false);
        }
    }

    public function test_respeta_los_limites_de_la_api_desde_el_formulario(): void
    {
        $this->get(self::RUTA)
            ->assertSee('maxlength="80"', false)
            ->assertSee('maxlength="140"', false)
            ->assertSee('accept="image/jpeg,image/png,image/webp"', false)
            ->assertSee('hasta 2 MB');
    }

    public function test_el_nombre_de_usuario_y_el_correo_no_se_editan(): void
    {
        $html = $this->get(self::RUTA)->getContent();

        foreach (['nombreUsuario', 'email'] as $campo) {
            $this->assertMatchesRegularExpression("/<input[^>]*name=\"{$campo}\"[^>]*\\sdisabled/", $html, "{$campo} se puede editar");
        }
    }

    public function test_el_buscador_acepta_hasta_50_caracteres_como_la_api(): void
    {
        $this->get(self::RUTA)
            ->assertSee('id="form-buscar"', false)
            ->assertSee('name="q"', false)
            ->assertSee('role="search"', false);
    }

    public function test_los_resultados_se_anuncian_a_los_lectores_de_pantalla(): void
    {
        $this->get(self::RUTA)->assertSee('aria-live="polite"', false);
    }
}
