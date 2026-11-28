<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreListaEsperaRequest;
use App\Http\Resources\ListaEsperaResource;
use App\Models\ListaEspera;
use App\Services\ListaEsperaService;
use Illuminate\Http\Request;

class ListaEsperaController extends Controller
{
    public function __construct(private ListaEsperaService $listaEsperaService)
    {
    }

    public function index(Request $request)
    {
        $entradas = $this->listaEsperaService->listar(
            $request->query('estado'),
            $request->query('valla_id') ? (int) $request->query('valla_id') : null,
            $request->boolean('solo_mias'),
            $request->user(),
        );

        return ListaEsperaResource::collection($entradas);
    }

    public function store(StoreListaEsperaRequest $request)
    {
        $entrada = $this->listaEsperaService->agregar($request->validated(), $request->user());

        return new ListaEsperaResource($entrada);
    }

    public function cancelar(Request $request, ListaEspera $listaEspera)
    {
        $entrada = $this->listaEsperaService->cancelar($listaEspera, $request->user());

        return new ListaEsperaResource($entrada);
    }
}
