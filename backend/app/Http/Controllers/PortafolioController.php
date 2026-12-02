<?php

namespace App\Http\Controllers;

use App\Services\PortafolioService;
use Illuminate\Http\Request;

class PortafolioController extends Controller
{
    public function __construct(private PortafolioService $portafolio)
    {
    }

    public function pdf(Request $request)
    {
        $datos = $request->validate([
            'ids' => ['nullable', 'array'],
            'ids.*' => ['integer', 'exists:vallas,id'],
            'estados' => ['nullable', 'array'],
            'estados.*' => ['string'],
            'provincia_id' => ['nullable', 'integer'],
            'busqueda' => ['nullable', 'string', 'max:100'],
            'version' => ['required', 'in:interna,externa,afiliada'],
            'preparado_para' => ['nullable', 'string', 'max:120'],
            'mostrar_precios' => ['nullable', 'boolean'],
            'mostrar_disponibilidad' => ['nullable', 'boolean'],
            'mostrar_coordenadas' => ['nullable', 'boolean'],
            'orden' => ['nullable', 'in:codigo,provincia,precio'],
            'titulo' => ['nullable', 'string', 'max:120'],
            'subtitulo' => ['nullable', 'string', 'max:120'],
        ]);

        $contenido = $this->portafolio->generar($datos, $request->user());

        $nombre = 'Portafolio-' . now()->format('Y-m-d') . '.pdf';

        return response($contenido, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $nombre . '"',
        ]);
    }
}
