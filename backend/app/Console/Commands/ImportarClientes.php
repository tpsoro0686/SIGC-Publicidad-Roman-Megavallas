<?php

namespace App\Console\Commands;

use App\Models\Cliente;
use Illuminate\Console\Command;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\IOFactory;

class ImportarClientes extends Command
{
    protected $signature = 'clientes:importar {archivo : Ruta del Excel (.xlsx), hoja "Clientes"}
                            {--simular : Solo revisa el archivo, sin guardar nada}';

    protected $description = 'Carga clientes desde un Excel (solo nombre; cédula, teléfono, correo y dirección son opcionales). Los que ya existen se saltan.';

    private const ENCABEZADOS = [
        'nombre' => 'nombre',
        'cedula' => 'cedula',
        'telefono' => 'telefono',
        'correo' => 'correo',
        'direccion' => 'direccion',
        'contacto' => 'contacto_nombre',
        'telefono contacto' => 'contacto_telefono',
    ];

    public function handle(): int
    {
        $archivo = $this->argument('archivo');

        if (! is_file($archivo)) {
            $this->error("No existe el archivo: {$archivo}");

            return self::FAILURE;
        }

        $libro = IOFactory::load($archivo);
        $hoja = $libro->getSheetByName('Clientes') ?? $libro->getActiveSheet();
        $filas = $hoja->toArray(null, true, true, false);

        $columnas = [];
        foreach (array_shift($filas) ?? [] as $posicion => $titulo) {
            $clave = self::ENCABEZADOS[$this->clave((string) $titulo)] ?? null;
            if ($clave) {
                $columnas[$posicion] = $clave;
            }
        }

        if (! in_array('nombre', $columnas, true)) {
            $this->error('Falta la columna "Nombre" en el encabezado.');

            return self::FAILURE;
        }

        $existentes = Cliente::pluck('nombre')->map(fn ($n) => $this->clave($n))->flip();
        $cedulas = Cliente::whereNotNull('cedula')->pluck('cedula')->map(fn ($c) => mb_strtoupper($c))->flip();

        $nuevos = [];
        $saltados = [];
        $errores = [];
        $vistos = [];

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

            $dato['nombre'] = preg_replace('/\s+/', ' ', $dato['nombre']);

            if (mb_strlen($dato['nombre']) > 150) {
                $errores[] = "Fila {$numero}: el nombre pasa de 150 letras.";

                continue;
            }

            $clave = $this->clave($dato['nombre']);

            if (isset($existentes[$clave]) || isset($vistos[$clave])) {
                $saltados[] = $dato['nombre'];

                continue;
            }

            if (! blank($dato['correo'] ?? null) && ! filter_var($dato['correo'], FILTER_VALIDATE_EMAIL)) {
                $errores[] = "Fila {$numero}: el correo \"{$dato['correo']}\" no es válido.";

                continue;
            }

            if (! blank($dato['cedula'] ?? null)) {
                $ced = mb_strtoupper($dato['cedula']);
                if (isset($cedulas[$ced])) {
                    $errores[] = "Fila {$numero}: la cédula {$dato['cedula']} ya existe.";

                    continue;
                }
                $cedulas[$ced] = true;
            }

            $vistos[$clave] = true;
            $nuevos[] = $dato;
        }

        $this->info(count($nuevos).' cliente(s) nuevo(s), '.count($saltados).' ya existían, '.count($errores).' con error.');

        foreach ($errores as $error) {
            $this->error('  '.$error);
        }

        if ($errores) {
            $this->error('No se guardó nada. Corrige el Excel y vuelve a probar.');

            return self::FAILURE;
        }

        if ($this->option('simular')) {
            $this->warn('Simulación: no se guardó nada.');

            return self::SUCCESS;
        }

        foreach ($nuevos as $dato) {
            Cliente::create($dato + ['estado' => 'Activo']);
        }

        $this->info('Listo. Clientes guardados.');

        return self::SUCCESS;
    }

    private function clave(string $texto): string
    {
        return mb_strtolower(trim(Str::ascii($texto)));
    }
}
