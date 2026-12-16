<?php

namespace Database\Factories;

use App\Enums\ColorAvatar;
use App\Enums\RolUsuario;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nombre' => fake()->name(),
            'nombre_usuario' => fake()->unique()->regexify('[a-z]{6,10}[0-9]{2}'),
            'email' => fake()->unique()->safeEmail(),
            'password' => static::$password ??= Hash::make('Parley123'),
            'color_avatar' => fake()->randomElement(ColorAvatar::cases()),
        ];
    }

    public function administrador(): static
    {
        return $this->afterMaking(fn (User $usuario) => $usuario->rol = RolUsuario::Administrador);
    }

    public function suspendido(): static
    {
        return $this->afterMaking(fn (User $usuario) => $usuario->suspendido_en = now());
    }
}
