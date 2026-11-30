<?php

namespace App\Console\Commands;

use App\Models\FotoValla;
use App\Models\Valla;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\IOFactory;

class ImportarFotos extends Command
{
    protected $signature = 'fotos:importar {carpeta : Carpeta que contiene las fotos}
                            {archivo : Excel (.xlsx), hoja "Fotos", con las columnas Archivo y Código}
                            {--simular : Solo revisa, sin copiar ni guardar nada}';

    protected $description = 'Sube fotos a las vallas según un Excel (Archivo + Código). Las filas sin código se saltan.';

    private const EXTENSIONES = ['jpg', 'jpeg', 'png', 'webp'];

    public function handle(): int
    {
        $carpeta = rtrim((string) $this->argument('carpeta'), '/\\');
        $archivo = $this->argument('archivo');

        if (! is_dir($carpeta) || ! is_file($archivo)) {
            $this->error('No existe la carpeta o el Excel.');

            return self::FAILURE;
        }

        $libro = IOFactory::load($archivo);
        $hoja = $libro->getSheetByName('Fotos') ?? $libro->getActiveSheet();
        $filas = $hoja->toArray(null, true, true, false);
        $encabezado = array_map(fn ($t) => Str::lower(Str::ascii(trim((string) $t))), array_shift($filas) ?? []);

        $colArchivo = array_search('archivo', $encabezado, true);
        $colCodigo = array_search('codigo', $encabezado, true);

        if ($colArchivo === false || $colCodigo === false) {
            $this->error('Faltan las columnas "Archivo" y "Código" en el encabezado.');

            return self::FAILURE;
        }

        $vallas = Valla::pluck('id', 'codigo')->mapWithKeys(fn ($id, $c) => [mb_strtoupper($c) => $id]);
        $listas = [];
        $sinCodigo = 0;
        $errores = [];

        foreach ($filas as $i => $fila) {
            $numero = $i + 2;
            $rel = trim((string) ($fila[$colArchivo] ?? ''));
            $codigo = mb_strtoupper(trim((string) ($fila[$colCodigo] ?? '')));

            if ($rel === '') {
                continue;
            }

            if ($codigo === '') {
                $sinCodigo++;

                continue;
            }

            $origen = $carpeta.'/'.$rel;
            $ext = Str::lower(pathinfo($rel, PATHINFO_EXTENSION));

            if (! isset($vallas[$codigo])) {
                $errores[] = "Fila {$numero}: no existe la valla {$codigo}.";
            } elseif (! is_file($origen)) {
                $errores[] = "Fila {$numero}: no se encontró el archivo {$rel}.";
            } elseif (! in_array($ext, self::EXTENSIONES, true)) {
                $errores[] = "Fila {$numero}: tipo de archivo no permitido ({$ext}).";
            } else {
                $listas[] = [$vallas[$codigo], $codigo, $origen, $ext, pathinfo($rel, PATHINFO_FILENAME)];
            }
        }

        $this->info(count($listas).' foto(s) listas, '.$sinCodigo.' sin código (se saltan), '.count($errores).' con error.');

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

        $disco = Storage::disk('public');
        $nuevas = 0;

        foreach ($listas as [$vallaId, $codigo, $origen, $ext, $nombre]) {
            $destino = 'vallas/'.Str::lower($codigo).'/'.Str::slug($nombre).'-'.substr(md5($origen), 0, 6).'.'.$ext;

            if (FotoValla::where('valla_id', $vallaId)->where('ruta_archivo', $destino)->exists()) {
                continue;
            }

            $disco->put($destino, file_get_contents($origen));
            FotoValla::create(['valla_id' => $vallaId, 'ruta_archivo' => $destino]);
            $nuevas++;
        }

        $this->info("Listo. {$nuevas} foto(s) guardadas.");

        return self::SUCCESS;
    }
}
