<?php

namespace App\Console\Commands;

use App\Contracts\VigilanteTokens;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('conexiones:cerrar-vencidas')]
#[Description('Cierra los WebSockets de los usuarios cuyo JWT venció y no se renovó')]
class CerrarConexionesVencidas extends Command
{
    public function handle(VigilanteTokens $vigilante): int
    {
        $cerrados = $vigilante->cerrarVencidas();

        $this->info('Conexiones cerradas por token vencido: '.count($cerrados).'.');

        return self::SUCCESS;
    }
}
