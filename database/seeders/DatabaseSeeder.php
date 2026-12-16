<?php

namespace Database\Seeders;

use App\Enums\ColorAvatar;
use App\Models\Conversacion;
use App\Models\Mensaje;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Datos de prueba: los 4 integrantes (Saray es administradora), un chat
 * individual y un grupo con algunos mensajes. Clave de todos: Parley123
 */
class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $saray = User::factory()->administrador()->create([
            'nombre' => 'Saray Cañarte',
            'nombre_usuario' => 'saray',
            'email' => 'saray@parley.test',
            'color_avatar' => ColorAvatar::Limon,
            'mensaje_estado' => 'Armando la base ✨',
        ]);
        $dome = User::factory()->create([
            'nombre' => 'Domínica Villagómez',
            'nombre_usuario' => 'dome',
            'email' => 'dome@parley.test',
            'color_avatar' => ColorAvatar::Rosa,
        ]);
        $danny = User::factory()->create([
            'nombre' => 'Danny Ayuquina',
            'nombre_usuario' => 'danny',
            'email' => 'danny@parley.test',
            'color_avatar' => ColorAvatar::Menta,
        ]);
        $jeancarlo = User::factory()->create([
            'nombre' => 'Jeancarlo Santi',
            'nombre_usuario' => 'jeancarlo',
            'email' => 'jeancarlo@parley.test',
            'color_avatar' => ColorAvatar::Cielo,
        ]);

        $individual = Conversacion::factory()->individual($saray, $dome)->create();
        $this->conversar($individual, [
            [$saray, 'Holaa, ya subí la base del proyecto 🙌'],
            [$dome, '¡Genial! La clono y la levanto ahorita'],
            [$saray, 'Cualquier cosa me avisas'],
        ]);

        $grupo = Conversacion::factory()->grupo($saray, $dome, $danny, $jeancarlo)->create([
            'nombre' => 'Equipo Distribuidas',
        ]);
        $this->conversar($grupo, [
            [$danny, 'Mañana a las 9 la reunión de 15 min'],
            [$jeancarlo, 'Listo, llevo realtime.js avanzado'],
            [$saray, 'Perfecto, el corte 1 es el martes a las 21:00'],
            [$dome, 'El guard jwt queda el lunes en la noche'],
        ]);
    }

    /**
     * Inserta los mensajes en orden (seq 1, 2, 3...) y deja los contadores como
     * los dejaría el envío real: cada emisor leyó hasta su propio mensaje.
     *
     * @param  array<int, array{0: User, 1: string}>  $mensajes
     */
    private function conversar(Conversacion $conversacion, array $mensajes): void
    {
        $participantes = $conversacion->participantes()->get()->keyBy('user_id');

        foreach ($mensajes as $i => [$emisor, $contenido]) {
            $seq = $i + 1;
            $mensaje = Mensaje::create([
                'conversacion_id' => $conversacion->id,
                'emisor_id' => $emisor->id,
                'seq' => $seq,
                'client_message_id' => (string) Str::uuid(),
                'contenido' => $contenido,
            ]);

            foreach ($participantes as $userId => $participante) {
                if ($userId === $emisor->id) {
                    $participante->leido_hasta_seq = $seq;
                    $participante->entregado_hasta_seq = $seq;
                    $participante->no_leidos = 0;
                } else {
                    $participante->no_leidos++;
                }
            }

            $conversacion->forceFill([
                'ultimo_seq' => $seq,
                'ultimo_mensaje_id' => $mensaje->id,
                'ultimo_mensaje_en' => $mensaje->created_at,
            ])->save();
        }

        $participantes->each->save();
    }
}
