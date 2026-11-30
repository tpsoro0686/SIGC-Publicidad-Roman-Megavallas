<?php

namespace App\Console\Commands;

use App\Models\Cliente;
use App\Models\Contrato;
use App\Models\Usuario;
use App\Models\Valla;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date;

class ImportarContratos extends Command
{
    protected $signature = 'contratos:importar {archivo : Excel (.xlsx), hoja "Contratos"}
                            {--usuario= : Correo de un ejecutivo al que asignar todos los contratos (por defecto quedan SIN ejecutivo)}
                            {--simular : Solo revisa el archivo, sin guardar nada}';

    protected $description = 'Carga contratos desde un Excel. Todo o nada. El monto queda en 0 y sin ejecutivo, para llenarlos después. "Indefinido" en el plazo crea un contrato sin fecha de término. No cambia el estado de las vallas.';

    public function handle(): int
    {
        $archivo = $this->argument('archivo');

        if (! is_file($archivo)) {
            $this->error("No existe el archivo: {$archivo}");

            return self::FAILURE;
        }

        $usuario = null;

        if ($this->option('usuario')) {
            $usuario = Usuario::where('correo', $this->option('usuario'))->first();

            if (! $usuario) {
                $this->error('No encontré el usuario '.$this->option('usuario'));

                return self::FAILURE;
            }
        }

        $libro = IOFactory::load($archivo);
        $hoja = $libro->getSheetByName('Contratos') ?? $libro->getActiveSheet();
        $filas = $hoja->toArray(null, true, true, false);
        $enc = array_map(fn ($t) => $this->clave((string) $t), array_shift($filas) ?? []);

        $col = [];
        foreach (['codigo valla' => 'valla', 'cliente' => 'cliente', 'plazo (meses)' => 'plazo', 'fecha inicio' => 'inicio', 'fecha termino' => 'fin'] as $titulo => $campo) {
            $pos = array_search($titulo, $enc, true);
            if ($pos === false) {
                $this->error("Falta la columna \"{$titulo}\" en el encabezado.");

                return self::FAILURE;
            }
            $col[$campo] = $pos;
        }

        $vallas = Valla::all()->keyBy(fn ($v) => mb_strtoupper($v->codigo));
        $clientes = Cliente::all()->keyBy(fn ($c) => $this->clave($c->nombre));
        $conContrato = Contrato::where('estado', 'Activo')->pluck('valla_id')->flip();
        $codigosUsados = Contrato::pluck('codigo')->flip();

        $listos = [];
        $errores = [];
        $vistas = [];

        foreach ($filas as $i => $fila) {
            $n = $i + 2;
            $codigo = mb_strtoupper(trim((string) ($fila[$col['valla']] ?? '')));

            if ($codigo === '') {
                continue;
            }

            $valla = $vallas[$codigo] ?? null;
            $cliente = $clientes[$this->clave((string) ($fila[$col['cliente']] ?? ''))] ?? null;
            $textoPlazo = trim((string) ($fila[$col['plazo']] ?? ''));
            $indefinido = (bool) preg_match('/^indef|^indif/i', $textoPlazo);
            $plazo = is_numeric($fila[$col['plazo']] ?? null) ? (int) $fila[$col['plazo']] : null;
            $inicio = $this->fecha($fila[$col['inicio']] ?? null);
            $fin = $this->fecha($fila[$col['fin']] ?? null);

            $p = [];
            if (! $valla) {
                $p[] = 'no existe la valla';
            } elseif (isset($conContrato[$valla->id]) || isset($vistas[$codigo])) {
                $p[] = 'la valla ya tiene un contrato activo';
            }
            if (! $cliente) {
                $p[] = 'el cliente "'.($fila[$col['cliente']] ?? '').'" no existe (carga primero los clientes)';
            }
            if ($indefinido) {
                $plazo = $fin = null; // sin plazo ni fecha de término; el inicio es opcional
            } else {
                if (! $plazo || $plazo < 1) {
                    $p[] = 'plazo inválido';
                }
                if (! $inicio || ! $fin) {
                    $p[] = 'fecha de inicio o de término inválida';
                } elseif ($fin->lt($inicio)) {
                    $p[] = 'la fecha de término es antes del inicio';
                }
            }

            if ($p) {
                $errores[] = "Fila {$n} ({$codigo}): ".implode('; ', $p);

                continue;
            }

            $vistas[$codigo] = true;
            $fechaCodigo = $inicio ?? now();
            $base = Str::limit("CT-{$valla->codigo}-{$fechaCodigo->format('m')}-{$fechaCodigo->format('y')}", 26, '');
            $cod = $base;
            for ($k = 2; isset($codigosUsados[$cod]); $k++) {
                $cod = "{$base}-{$k}";
            }
            $codigosUsados[$cod] = true;

            $listos[] = [
                'valla_id' => $valla->id,
                'cliente_id' => $cliente->id,
                'usuario_id' => $usuario?->id,
                'codigo' => $cod,
                'monto_usd' => 0,
                'plazo_meses' => $plazo,
                'fecha_inicio' => $inicio?->toDateString(),
                'fecha_fin' => $fin?->toDateString(),
                'indefinido' => $indefinido,
                'estado' => $fin && $fin->lt(now()->startOfDay()) ? 'Finalizado' : 'Activo',
            ];
        }

        $this->info(count($listos).' contrato(s) listos, '.count($errores).' con error.');

        foreach ($errores as $e) {
            $this->error('  '.$e);
        }

        if ($errores) {
            $this->error('No se guardó nada. Corrige el Excel y vuelve a probar.');

            return self::FAILURE;
        }

        if ($this->option('simular')) {
            $this->warn('Simulación: no se guardó nada.');

            return self::SUCCESS;
        }

        DB::transaction(function () use ($listos) {
            foreach ($listos as $dato) {
                Contrato::create($dato);
            }
        });

        $this->info('Listo. Contratos guardados'.($usuario ? ' a nombre de '.$usuario->correo : ' sin ejecutivo').'. El monto quedó en 0.');

        return self::SUCCESS;
    }

    private function fecha(mixed $valor): ?Carbon
    {
        if ($valor === null || $valor === '') {
            return null;
        }

        try {
            return is_numeric($valor)
                ? Carbon::instance(Date::excelToDateTimeObject($valor))->startOfDay()
                : Carbon::parse((string) $valor)->startOfDay();
        } catch (\Throwable) {
            return null;
        }
    }

    private function clave(string $texto): string
    {
        return mb_strtolower(trim(Str::ascii($texto)));
    }
}
