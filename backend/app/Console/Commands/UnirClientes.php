<?php

namespace App\Console\Commands;

use App\Models\Cliente;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class UnirClientes extends Command
{
    protected $signature = 'clientes:unir {sobrante : Nombre del cliente repetido (se borra)}
                            {principal : Nombre del cliente que se queda}
                            {--simular : Solo muestra lo que haría}';

    protected $description = 'Une dos clientes que son el mismo: pasa los contratos, reservas y lista de espera al principal y borra el repetido.';

    public function handle(): int
    {
        $sobrante = Cliente::whereRaw('lower(nombre) = ?', [mb_strtolower($this->argument('sobrante'))])->first();
        $principal = Cliente::whereRaw('lower(nombre) = ?', [mb_strtolower($this->argument('principal'))])->first();

        if (! $sobrante || ! $principal) {
            $this->error('No encontré uno de los dos clientes. Revisa los nombres.');

            return self::FAILURE;
        }

        if ($sobrante->id === $principal->id) {
            $this->error('Son el mismo cliente.');

            return self::FAILURE;
        }

        $tablas = ['contratos', 'reservas', 'lista_espera'];
        $cuenta = collect($tablas)->mapWithKeys(fn ($t) => [$t => DB::table($t)->where('cliente_id', $sobrante->id)->count()]);

        foreach ($cuenta as $tabla => $n) {
            $this->line("  {$tabla}: {$n} pasan a \"{$principal->nombre}\"");
        }

        if ($this->option('simular')) {
            $this->line('Simulación: no se cambió nada.');

            return self::SUCCESS;
        }

        DB::transaction(function () use ($tablas, $sobrante, $principal) {
            // El contrato único del cliente repetido se junta con el del principal
            $grupoPrincipal = \App\Models\ContratoCliente::paraCliente($principal->id);

            DB::table('contratos')->where('cliente_id', $sobrante->id)->update(['contrato_cliente_id' => $grupoPrincipal->id]);

            \App\Models\ContratoCliente::where('cliente_id', $sobrante->id)->delete();

            foreach ($tablas as $tabla) {
                DB::table($tabla)->where('cliente_id', $sobrante->id)->update(['cliente_id' => $principal->id]);
            }

            foreach (['cedula', 'telefono', 'correo', 'direccion', 'contacto_nombre', 'contacto_telefono'] as $campo) {
                if (blank($principal->{$campo}) && ! blank($sobrante->{$campo})) {
                    $principal->{$campo} = $sobrante->{$campo};
                }
            }
            $sobrante->delete();
            $principal->save();
        });

        $this->info("Listo: \"{$sobrante->nombre}\" se unió a \"{$principal->nombre}\".");

        return self::SUCCESS;
    }
}
