<?php

namespace App\Console\Commands;

use App\Services\ListaEsperaService;
use Illuminate\Console\Command;

class EnviarAvisosListaEspera extends Command
{
    protected $signature = 'lista-espera:avisar';

    protected $description = 'Avisa al ejecutivo del primero en lista de espera cuando faltan pocos días para que termine la ocupación de la valla.';

    public function handle(ListaEsperaService $listaEsperaService): int
    {
        $enviados = $listaEsperaService->enviarAvisosPrevios();

        $this->info("Avisos de lista de espera enviados: {$enviados}");

        return self::SUCCESS;
    }
}
