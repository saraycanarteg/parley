<?php

namespace Database\Factories;

use App\Enums\TipoConversacion;
use App\Models\Conversacion;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class ConversacionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'tipo' => TipoConversacion::Grupo,
            'nombre' => ucfirst(fake()->words(2, true)),
        ];
    }

    public function grupo(User ...$miembros): static
    {
        return $this->state(fn () => ['creador_id' => $miembros[0]->id ?? null])
            ->afterCreating(fn (Conversacion $c) => $this->agregar($c, $miembros));
    }

    public function individual(User $a, User $b): static
    {
        return $this->state(fn () => [
            'tipo' => TipoConversacion::Individual,
            'nombre' => null,
            'creador_id' => $a->id,
            'clave_individual' => Conversacion::claveIndividual($a->id, $b->id),
        ])->afterCreating(fn (Conversacion $c) => $this->agregar($c, [$a, $b]));
    }

    private function agregar(Conversacion $conversacion, array $usuarios): void
    {
        foreach ($usuarios as $usuario) {
            $conversacion->participantes()->create(['user_id' => $usuario->id]);
        }
    }
}
