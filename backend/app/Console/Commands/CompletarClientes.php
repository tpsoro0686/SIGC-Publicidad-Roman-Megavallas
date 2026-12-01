<?php

namespace App\Console\Commands;

use App\Models\Cliente;
use Illuminate\Console\Command;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\IOFactory;

class CompletarClientes extends Command
{
    protected $signature = 'clientes:completar {archivo : Excel (.xlsx), hoja "Datos de clientes"}
                            {--simular : Solo revisa, sin guardar nada}';

    protected $description = 'Completa cédula, teléfono, correo y dirección de clientes que ya existen (busca por nombre). Solo llena lo que está vacío, nunca borra ni cambia datos que ya tienen.';

    private const ENCABEZADOS = [
        'nombre en el sistema' => 'nombre',
        'nombre' => 'nombre',
        'cedula' => 'cedula',
        'telefono' => 'telefono',
        'correo' => 'correo',
        'direccion' => 'direccion',
    ];

    public function handle(): int
    {
        $archivo = $this->argument('archivo');

        if (! is_file($archivo)) {
            $this->error("No existe el archivo: {$archivo}");

            return self::FAILURE;
        }

        $libro = IOFactory::load($archivo);
        $hoja = $libro->getSheetByName('Datos de clientes') ?? $libro->getActiveSheet();
        $filas = $hoja->toArray(null, true, true, false);

        $columnas = [];
        foreach (array_shift($filas) ?? [] as $posicion => $titulo) {
            $clave = self::ENCABEZADOS[$this->clave((string) $titulo)] ?? null;
            if ($clave) {
                $columnas[$posicion] = $clave;
            }
        }

        if (! in_array('nombre', $columnas, true)) {
            $this->error('Falta la columna "Nombre en el sistema".');

            return self::FAILURE;
        }

        $clientes = Cliente::all()->keyBy(fn ($c) => $this->clave($c->nombre));
        $cedulasUsadas = Cliente::whereNotNull('cedula')->pluck('id', 'cedula')->mapWithKeys(fn ($id, $c) => [mb_strtoupper($c) => $id]);

        $cambios = [];
        $errores = [];
        $noEncontrados = [];

        foreach ($filas as $indice => $fila) {
            $numero = $indice + 2;
            $dato = [];
            foreach ($columnas as $posicion => $campo) {
                $valor = $fila[$posicion] ?? null;
                $valor = is_string($valor) ? trim($valor) : $valor;
                $dato[$campo] = ($valor === '' || $valor === null) ? null : (string) $valor;
            }

            if (blank($dato['nombre'] ?? null)) {
                continue;
            }

            $cliente = $clientes[$this->clave($dato['nombre'])] ?? null;

            if (! $cliente) {
                $noEncontrados[] = $dato['nombre'];

                continue;
            }

            if (! blank($dato['correo'] ?? null) && ! filter_var($dato['correo'], FILTER_VALIDATE_EMAIL)) {
                $errores[] = "Fila {$numero}: el correo \"{$dato['correo']}\" no es válido.";

                continue;
            }

            $nuevo = [];
            foreach (['cedula', 'telefono', 'correo', 'direccion'] as $campo) {
                if (blank($cliente->{$campo}) && ! blank($dato[$campo] ?? null)) {
                    $nuevo[$campo] = $dato[$campo];
                }
            }

            if (isset($nuevo['cedula'])) {
                $ced = mb_strtoupper($nuevo['cedula']);
                if (isset($cedulasUsadas[$ced]) && $cedulasUsadas[$ced] !== $cliente->id) {
                    $errores[] = "Fila {$numero}: la cédula {$nuevo['cedula']} ya la tiene otro cliente.";

                    continue;
                }
                $cedulasUsadas[$ced] = $cliente->id;
            }

            if ($nuevo) {
                $cambios[] = [$cliente, $nuevo];
            }
        }

        $this->info(count($cambios).' cliente(s) por completar, '.count($noEncontrados).' no se encontraron, '.count($errores).' con error.');

        foreach ($noEncontrados as $nombre) {
            $this->warn("  No existe en el sistema: {$nombre}");
        }

        foreach ($errores as $error) {
            $this->error('  '.$error);
        }

        if ($errores) {
            $this->error('No se guardó nada. Corrige el Excel y vuelve a probar.');

            return self::FAILURE;
        }

        if ($this->option('simular')) {
            $this->line('Simulación: no se guardó nada.');

            return self::SUCCESS;
        }

        foreach ($cambios as [$cliente, $nuevo]) {
            $cliente->update($nuevo);
        }

        $this->info('Listo, clientes completados.');

        return self::SUCCESS;
    }

    private function clave(string $texto): string
    {
        return mb_strtolower(trim(preg_replace('/\s+/', ' ', Str::ascii($texto))));
    }
}
