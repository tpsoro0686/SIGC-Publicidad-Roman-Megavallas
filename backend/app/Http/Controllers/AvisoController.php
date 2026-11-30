<?php

namespace App\Http\Controllers;

use App\Services\AvisoService;
use Illuminate\Http\Request;

class AvisoController extends Controller
{
    public function __construct(private AvisoService $avisoService)
    {
    }

    public function index(Request $request)
    {
        return response()->json($this->avisoService->listar($request->user()->load('rol')));
    }

    public function leer(Request $request)
    {
        $datos = $request->validate([
            'claves' => ['required', 'array', 'max:100'],
            'claves.*' => ['string', 'max:120'],
        ]);

        $this->avisoService->marcarLeidos($request->user(), $datos['claves']);

        return response()->json($this->avisoService->listar($request->user()->load('rol')));
    }

    public function leerTodos(Request $request)
    {
        $usuario = $request->user()->load('rol');

        $this->avisoService->marcarTodos($usuario);

        return response()->json($this->avisoService->listar($usuario));
    }
}
