<?php

namespace App\Services;

use App\Contracts\VerificadorSalud;
use Illuminate\Database\ConnectionInterface;
use Throwable;

class SaludService implements VerificadorSalud
{
    public function __construct(private ConnectionInterface $db) {}

    public function verificar(): array
    {
        try {
            $this->db->select('select 1');
            $baseDeDatos = 'ok';
        } catch (Throwable) {
            $baseDeDatos = 'caida';
        }

        return [
            'estado' => $baseDeDatos === 'ok' ? 'ok' : 'degradado',
            'baseDeDatos' => $baseDeDatos,
        ];
    }
}
