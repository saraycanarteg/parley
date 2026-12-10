<?php

namespace App\Console\Commands;

use App\Contracts\SincronizadorPresencia;
use App\Exceptions\TiempoReal\PresenciaNoDisponible;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

#[Signature('presencia:sincronizar')]
#[Description('Guarda quién se conectó y se desconectó según el canal de presencia de Reverb')]
class SincronizarPresencia extends Command
{
    public function handle(SincronizadorPresencia $presencia): int
    {
        try {
            $cambios = $presencia->sincronizar();
        } catch (PresenciaNoDisponible $e) {
            Log::warning($e->getMessage(), ['causa' => $e->getPrevious()?->getMessage()]);
            $this->warn($e->getMessage().' No se cambió nada.');

            return self::FAILURE;
        }

        $this->info(sprintf(
            'Conectados: %d. Desconectados: %d.',
            count($cambios['conectados']),
            count($cambios['desconectados']),
        ));

        return self::SUCCESS;
    }
}
