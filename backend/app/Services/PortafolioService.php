<?php

namespace App\Services;

use App\Models\Contrato;
use App\Models\Usuario;
use App\Models\Valla;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;

/**
 * Portafolio de vallas en PDF (una lámina por valla). Versiones: venta interna (precio del sistema),
 * agencia externa (+25 % a la renta) y agencia afiliada con convenio (+30 %). La instalación no cambia.
 */
class PortafolioService
{
    // Tamaño de la foto en la lámina (puntos) y calidad con la que se guarda en el PDF
    private const FOTO_ANCHO = 532;
    public const PORCENTAJES = ['interna' => 0, 'externa' => 25, 'afiliada' => 30];

    private const FOTO_ALTO = 344;
    private const FOTO_ESCALA = 1.4;

    public function generar(array $opciones, Usuario $usuario): string
    {
        $vallas = $this->vallas($opciones);

        $porcentaje = self::PORCENTAJES[$opciones['version'] ?? 'interna'] ?? 0;

        $mostrarPrecios = (bool) ($opciones['mostrar_precios'] ?? true);

        $laminas = $vallas->map(fn (Valla $v) => $this->lamina($v, $porcentaje, $mostrarPrecios, $opciones))->all();

        set_time_limit(300);

        ini_set('memory_limit', '1024M');

        return Pdf::loadView('portafolio.pdf', [
            'titulo' => $opciones['titulo'] ?? 'Portafolio de vallas',
            'subtitulo' => $opciones['subtitulo'] ?? now()->locale('es')->translatedFormat('F Y'),
            'agencia' => trim((string) ($opciones['preparado_para'] ?? '')) ?: null,
            'laminas' => $laminas,
            'usuario' => $usuario,
            'logo' => $this->dataUri(resource_path('img/logo-roman.jpg'), 'image/jpeg'),
            'logoLamina' => $this->dataUri(resource_path('img/logo-slide.png'), 'image/png'),
            'mapa' => $this->dataUri(resource_path('img/mapa.png'), 'image/png'),
            'etiqueta' => $this->dataUri(resource_path('img/etiqueta.png'), 'image/png'),
            'fondo' => $this->dataUri(resource_path('img/fondo-valla.jpg'), 'image/jpeg'),
        ])->setPaper([0, 0, 960, 540])->output();
    }

    public function precioAgencia(?float $renta, float $porcentaje): ?float
    {
        return $renta === null ? null : round($renta * (1 + $porcentaje / 100));
    }

    private function vallas(array $opciones)
    {
        $consulta = Valla::with(['provincia', 'fotos', 'contratos' => fn ($q) => $q->where('estado', 'Activo')]);

        if (! empty($opciones['ids'])) {

            $consulta->whereIn('id', $opciones['ids']);

        } else {

            if (! empty($opciones['estados'])) {

                $consulta->whereIn('estado', $opciones['estados']);

            }

            if (! empty($opciones['provincia_id'])) {

                $consulta->where('provincia_id', $opciones['provincia_id']);

            }

            if (! empty($opciones['busqueda'])) {

                $texto = '%' . $opciones['busqueda'] . '%';

                $consulta->where(fn ($q) => $q->where('codigo', 'like', $texto)->orWhere('referencia', 'like', $texto));

            }

        }

        $vallas = $consulta->get();

        $ordenadas = match ($opciones['orden'] ?? 'codigo') {
            'provincia' => $vallas->sortBy([['provincia.nombre', 'asc'], ['codigo', 'asc']]),
            'precio' => $vallas->sortBy([['precio_normal', 'asc'], ['codigo', 'asc']]),
            default => $vallas->sortBy('codigo', SORT_NATURAL),
        };

        return $ordenadas->values();
    }

    private function lamina(Valla $v, float $porcentaje, bool $mostrarPrecios, array $opciones): array
    {
        [$nombre, $ubicacion] = $this->separarReferencia((string) $v->referencia);

        $renta = $v->precio_normal !== null ? (float) $v->precio_normal : null;

        if ($porcentaje > 0) {

            $renta = $this->precioAgencia($renta, $porcentaje);

        }

        $instalacion = $v->precio_instalacion !== null ? (float) $v->precio_instalacion : null;

        return [
            'codigo' => $v->codigo,
            'nombre' => $nombre,
            'ubicacion' => $ubicacion,
            'coordenadas' => ($opciones['mostrar_coordenadas'] ?? true) && $v->latitud && $v->longitud
                ? sprintf('Lat. %s  Lon. %s', $v->latitud, $v->longitud) : null,
            'medidas' => $v->tamano ? $this->medidas((string) $v->tamano) : 'Consultar',
            'disponibilidad' => ($opciones['mostrar_disponibilidad'] ?? true) ? $this->disponibilidad($v) : null,
            'vehiculos' => $v->vehiculos_diarios ? $this->dinero((float) $v->vehiculos_diarios, false) : null,
            'vehiculos_mes' => $v->vehiculos_diarios ? $this->dinero((float) $v->vehiculos_diarios * 30, false) : null,
            'renta' => $mostrarPrecios ? ($renta !== null ? '$' . $this->dinero($renta) . ' + IVA' : 'Consultar') : null,
            'instalacion' => $mostrarPrecios ? ($instalacion !== null ? '$' . $this->dinero($instalacion) . ' + IVA' : 'Consultar') : null,
            'foto' => $this->foto($v),
        ];
    }

    /** "Nombre del lugar. Dirección completa" -> [nombre, dirección] */
    private function separarReferencia(string $referencia): array
    {
        $partes = preg_split('/\.\s+/', trim($referencia), 2);

        if (count($partes) === 2 && $partes[1] !== '') {

            return [rtrim($partes[0], '.'), $partes[1]];

        }

        return [$referencia, $referencia];
    }

    private function medidas(string $tamano): string
    {
        $limpio = trim(preg_replace('/\s*(mts?|m)\s*$/i', '', $tamano));

        return str_replace(['x', 'X'], ' X ', preg_replace('/\s+/', '', $limpio)) . ' mts';
    }

    private function disponibilidad(Valla $v): string
    {
        if ($v->estado === 'Disponible') {

            return 'DISPONIBLE: INMEDIATA';

        }

        if ($v->estado === 'Alquilada') {

            $fin = $v->contratos->whereNotNull('fecha_fin')->min('fecha_fin') ?? $v->ocupada_hasta;

            return $fin ? 'DISPONIBLE EL: ' . \Carbon\Carbon::parse($fin)->format('d/m/Y') : 'DISPONIBILIDAD: CONSULTAR';

        }

        return 'DISPONIBILIDAD: CONSULTAR';
    }

    private function dinero(float $valor, bool $conCentavos = true): string
    {
        return number_format($valor, ($conCentavos && floor($valor) != $valor) ? 2 : 0, ',', '.');
    }

    /** Foto recortada al tamaño exacto del recuadro y comprimida (si no hay foto, null). */
    private function foto(Valla $v): ?string
    {
        $foto = $v->fotos->first();

        if (! $foto || ! Storage::disk('public')->exists($foto->ruta_archivo)) {

            return null;

        }

        $ruta = Storage::disk('public')->path($foto->ruta_archivo);

        $origen = @file_get_contents($ruta);

        $imagen = $origen ? @imagecreatefromstring($origen) : false;

        if (! $imagen) {

            return null;

        }

        $anchoFinal = (int) (self::FOTO_ANCHO * self::FOTO_ESCALA);

        $altoFinal = (int) (self::FOTO_ALTO * self::FOTO_ESCALA);

        $ancho = imagesx($imagen);

        $alto = imagesy($imagen);

        // Recorte centrado con la misma proporción del recuadro
        $proporcion = $anchoFinal / $altoFinal;

        if ($ancho / $alto > $proporcion) {

            $nuevoAncho = (int) ($alto * $proporcion);

            $x = (int) (($ancho - $nuevoAncho) / 2);

            $y = 0;

            $ancho = $nuevoAncho;

        } else {

            $nuevoAlto = (int) ($ancho / $proporcion);

            $x = 0;

            $y = (int) (($alto - $nuevoAlto) / 2);

            $alto = $nuevoAlto;

        }

        $salida = imagecreatetruecolor($anchoFinal, $altoFinal);

        imagecopyresampled($salida, $imagen, 0, 0, $x, $y, $anchoFinal, $altoFinal, $ancho, $alto);

        ob_start();

        imagejpeg($salida, null, 78);

        $jpg = ob_get_clean();

        imagedestroy($imagen);

        imagedestroy($salida);

        return 'data:image/jpeg;base64,' . base64_encode($jpg);
    }

    private function dataUri(string $ruta, string $mime): string
    {
        return 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($ruta));
    }
}
