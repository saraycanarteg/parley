<?php

namespace Tests\Feature;

use App\Models\Conversacion;
use App\Models\Mensaje;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class EsquemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_el_seeder_crea_usuarios_y_chats(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(4, User::count());
        $this->assertTrue(User::where('nombre_usuario', 'saray')->first()->esAdministrador());

        $grupo = Conversacion::where('nombre', 'Equipo Distribuidas')->first();
        $this->assertSame(4, $grupo->participantes()->count());
        $this->assertSame(4, $grupo->ultimo_seq);
        $this->assertSame(4, $grupo->ultimoMensaje->seq);
    }

    public function test_no_permite_dos_chats_individuales_entre_las_mismas_personas(): void
    {
        [$a, $b] = User::factory()->count(2)->create();
        Conversacion::factory()->individual($a, $b)->create();

        $this->expectException(QueryException::class);
        Conversacion::factory()->individual($b, $a)->create();
    }

    public function test_no_permite_repetir_el_seq_en_una_conversacion(): void
    {
        [$a, $b] = User::factory()->count(2)->create();
        $chat = Conversacion::factory()->individual($a, $b)->create();
        $this->crearMensaje($chat, $a, 1);

        $this->expectException(QueryException::class);
        $this->crearMensaje($chat, $b, 1);
    }

    public function test_el_mismo_client_message_id_no_se_guarda_dos_veces(): void
    {
        [$a, $b] = User::factory()->count(2)->create();
        $chat = Conversacion::factory()->individual($a, $b)->create();
        $uuid = (string) Str::uuid();
        $this->crearMensaje($chat, $a, 1, $uuid);

        $this->expectException(QueryException::class);
        $this->crearMensaje($chat, $a, 2, $uuid);
    }

    public function test_rechaza_mensajes_de_mas_de_2000_caracteres(): void
    {
        [$a, $b] = User::factory()->count(2)->create();
        $chat = Conversacion::factory()->individual($a, $b)->create();

        $this->expectException(QueryException::class);
        $this->crearMensaje($chat, $a, 1, contenido: str_repeat('a', 2001));
    }

    private function crearMensaje(Conversacion $chat, User $emisor, int $seq, ?string $uuid = null, string $contenido = 'hola'): Mensaje
    {
        return Mensaje::create([
            'conversacion_id' => $chat->id,
            'emisor_id' => $emisor->id,
            'seq' => $seq,
            'client_message_id' => $uuid ?? (string) Str::uuid(),
            'contenido' => $contenido,
        ]);
    }
}
