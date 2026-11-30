<?php

namespace App\Console\Commands;

use App\Mail\ResumenDiarioMail;
use App\Models\Configuracion;
use App\Models\Usuario;
use App\Services\AvisoService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

class EnviarResumenDiario extends Command
{
    protected $signature = 'avisos:resumen-diario';

    protected $description = 'Envía por correo a cada ejecutivo (y al Administrador de Empresa) lo que tiene pendiente hoy. No envía si no hay nada urgente o próximo.';

    public function handle(AvisoService $avisoService): int
    {
        $avisoService->limpiarAntiguos();

        if (! Configuracion::actual()->notificaciones_activas) {
            $this->info('Notificaciones desactivadas: no se envió nada.');

            return self::SUCCESS;
        }

        $enviados = 0;

        Usuario::with('rol')
            ->where('estado', 'Activo')
            ->whereHas('rol', fn ($q) => $q->whereIn('nombre', ['Ejecutivo', 'Administrador Empresa']))
            ->get()
            ->each(function (Usuario $usuario) use ($avisoService, &$enviados) {
                if (! $usuario->correo) {
                    return;
                }

                // Solo lo urgente o próximo: la información suelta (por ejemplo un pago recibido) no justifica un correo.
                $avisos = $avisoService->calcular($usuario)
                    ->filter(fn (array $aviso) => $aviso['urgencia'] !== 'baja')
                    ->map(function (array $aviso) {
                        unset($aviso['orden']);

                        return $aviso;
                    })
                    ->values()
                    ->all();

                if ($avisos === []) {
                    return;
                }

                try {
                    Mail::to([['email' => $usuario->correo, 'name' => $usuario->nombre]])->send(new ResumenDiarioMail($usuario, $avisos));
                    $enviados++;
                }
                catch (\Throwable $error) {
                    report($error);
                }
            });

        $this->info("Resúmenes diarios enviados: {$enviados}");

        return self::SUCCESS;
    }
}
