<?php

namespace Tests\Feature;

use Tests\TestCase;

class ComponentesTiempoRealTest extends TestCase
{
    public function test_ticks_muestra_solo_la_variante_del_estado(): void
    {
        $html = (string) $this->blade('<x-ticks :conversacion-id="7" :seq="12" estado="leido" />');

        $this->assertStringContainsString('data-conversacion="7"', $html);
        $this->assertStringContainsString('data-seq="12"', $html);
        $this->assertStringContainsString('aria-label="Leído"', $html);
        $this->assertMatchesRegularExpression('/data-variante="enviado"\s+hidden/', $html);
        $this->assertMatchesRegularExpression('/data-variante="entregado"\s+hidden/', $html);
        $this->assertDoesNotMatchRegularExpression('/data-variante="leido"\s+hidden/', $html);
        $this->assertStringContainsString('bg-menta', $html);
    }

    public function test_ticks_por_defecto_es_enviado(): void
    {
        $this->blade('<x-ticks :conversacion-id="7" :seq="1" />')
            ->assertSee('data-estado="enviado"', false)
            ->assertSee('aria-label="Enviado"', false);
    }

    public function test_escribiendo_empieza_oculto_y_anuncia_los_cambios(): void
    {
        $this->blade('<x-escribiendo :conversacion-id="7" />')
            ->assertSee('data-escribiendo-en="7"', false)
            ->assertSee('aria-live="polite"', false)
            ->assertSee('hidden', false)
            ->assertSee('motion-safe:animate-bounce', false);
    }
}
