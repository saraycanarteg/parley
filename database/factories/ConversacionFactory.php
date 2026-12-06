<?php

namespace Database\Factories;

use App\Enums\TipoConversacion;
use App\Models\Conversacion;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Crea la conversación con sus participantes. Por defecto es un grupo de 3.
 *
 * @extends Factory<Conversacion>
 */
class ConversacionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'tipo' => TipoConversacion::Grupo,
            'nombre' => ucfirst(fake()->words(2, true)),
        ];
    }

    /**
     * Grupo con estos miembros; el primero es el creador.
     */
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

    /**
     * @param  array<int, User>  $usuarios
     */
    private function agregar(Conversacion $conversacion, array $usuarios): void
    {
        foreach ($usuarios as $usuario) {
            $conversacion->participantes()->create(['user_id' => $usuario->id]);
        }
    }
}
