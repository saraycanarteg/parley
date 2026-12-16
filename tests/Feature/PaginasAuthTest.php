<?php

namespace Tests\Feature;

use Tests\TestCase;

class PaginasAuthTest extends TestCase
{
    private const RUTA_LOGIN = '/login';

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_muestra_el_inicio_de_sesion(): void
    {
        $this->get(self::RUTA_LOGIN)
            ->assertOk()
            ->assertSee('Hola de nuevo.')
            ->assertSee('id="form-login"', false)
            ->assertSee('method="post"', false)
            ->assertSee('name="email"', false)
            ->assertSee('name="password"', false)
            ->assertSee(route('registro'), false);
    }

    public function test_el_login_ofrece_entrar_con_google(): void
    {
        $this->get(self::RUTA_LOGIN)
            ->assertOk()
            ->assertSee('data-google', false)
            ->assertSee('href="/api/auth/google/redirect"', false)
            ->assertSee('Continuar con Google');
    }

    public function test_el_login_tiene_un_aviso_para_cada_motivo_de_la_url(): void
    {
        $respuesta = $this->get(self::RUTA_LOGIN)->assertOk();

        foreach (['registrado', 'vencida', 'google-cancelado', 'google-error', 'google-suspendida'] as $aviso) {
            $respuesta->assertSee("data-aviso=\"{$aviso}\"", false);
        }
    }

    public function test_la_pagina_de_retorno_de_google_la_completa_auth_js(): void
    {
        $this->get('/auth/google/retorno')
            ->assertOk()
            ->assertSee('id="retorno-google"', false)
            ->assertSee('data-retorno-espera', false)
            ->assertSee(route('login'), false);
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

    public function test_no_deja_enviar_hasta_que_cargue_el_javascript(): void
    {
        // Sin JS el navegador haría POST a la página y respondería 405
        foreach ([self::RUTA_LOGIN, '/registro'] as $ruta) {
            $this->assertMatchesRegularExpression(
                '/<button[^>]*type="submit"[^>]*\sdisabled="disabled"/',
                $this->get($ruta)->assertOk()->getContent(),
                "El botón de {$ruta} llega habilitado",
            );
        }
    }
}
