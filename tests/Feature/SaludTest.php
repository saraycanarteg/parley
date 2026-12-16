<?php

namespace Tests\Feature;

use App\Contracts\VerificadorSalud;
use Tests\TestCase;

class SaludTest extends TestCase
{
    public function test_responde_200_con_la_base_disponible(): void
    {
        $this->getJson('/api/salud')
            ->assertOk()
            ->assertJson(['estado' => 'ok', 'baseDeDatos' => 'ok'])
            ->assertJsonStructure(['timestamp']);
    }

    public function test_responde_503_si_la_base_esta_caida(): void
    {
        $this->app->instance(VerificadorSalud::class, new class implements VerificadorSalud
        {
            public function verificar(): array
            {
                return ['estado' => 'degradado', 'baseDeDatos' => 'caida'];
            }
        });

        $this->getJson('/api/salud')->assertStatus(503);
    }
}
