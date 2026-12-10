<?php

namespace App\Repositories;

use App\Contracts\SesionWsRepositorio;
use App\Enums\NivelEvento;
use App\Models\EventoSistema;
use App\Models\SesionWs;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

class SesionWsRepositorioEloquent implements SesionWsRepositorio
{
    public function idsEnLinea(): array
    {
        return SesionWs::where('en_linea', true)->pluck('user_id')->map(fn ($id) => (int) $id)->all();
    }

    public function registrarCambios(array $conectados, array $desconectados, CarbonInterface $momento): void
    {
        if ($conectados === [] && $desconectados === []) {
            return;
        }

        DB::transaction(function () use ($conectados, $desconectados, $momento) {
            // Upsert atómico (INSERT ... ON CONFLICT (user_id) DO UPDATE): una fila por usuario,
            // aunque dos procesos registren al mismo usuario a la vez (RNF-02)
            SesionWs::upsert(
                array_map(fn (int $id) => [
                    'user_id' => $id, 'en_linea' => true, 'conectado_en' => $momento, 'updated_at' => $momento,
                ], $conectados),
                ['user_id'],
                ['en_linea', 'conectado_en', 'updated_at'],
            );

            SesionWs::upsert(
                array_map(fn (int $id) => [
                    'user_id' => $id, 'en_linea' => false, 'desconectado_en' => $momento, 'updated_at' => $momento,
                ], $desconectados),
                ['user_id'],
                ['en_linea', 'desconectado_en', 'updated_at'],
            );

            // "Últ. vez": se guarda al entrar y al salir, así nunca queda una fecha vieja
            User::whereIn('id', [...$conectados, ...$desconectados])->update(['ultima_conexion' => $momento]);

            $this->registrarEnBitacora('ws.conectado', 'Se conectó por WebSocket', $conectados, $momento);
            $this->registrarEnBitacora('ws.desconectado', 'Se desconectó del WebSocket', $desconectados, $momento);
        });
    }

    /** @param  list<int>  $ids */
    private function registrarEnBitacora(string $tipo, string $descripcion, array $ids, CarbonInterface $momento): void
    {
        if ($ids === []) {
            return;
        }

        EventoSistema::insert(array_map(fn (int $id) => [
            'nivel' => NivelEvento::Info->value,
            'tipo' => $tipo,
            'descripcion' => $descripcion,
            'user_id' => $id,
            'created_at' => $momento,
        ], $ids));
    }
}
