<?php

namespace App\Http\Controllers;

use App\Http\Requests\RenovarContratoRequest;
use App\Http\Requests\StoreContratoRequest;
use App\Http\Resources\ContratoResource;
use App\Models\Contrato;
use App\Services\ContratoService;
use Illuminate\Http\Request;

class ContratoController extends Controller
{
    public function __construct(private ContratoService $contratoService)
    {
    }

        public function index(Request $request)
    {
        $contratos = $this->contratoService->listar($request->query('estado'), $request->user());

        return ContratoResource::collection($contratos);
    }

    public function store(StoreContratoRequest $request)
    {
        $contrato = $this->contratoService->crear($request->validated(), $request->user());

        return new ContratoResource($contrato);
    }

    public function ejecutivos()
    {
        return response()->json($this->contratoService->ejecutivos());
    }

    public function asignarEjecutivo(Request $request, Contrato $contrato)
    {
        $datos = $request->validate([
            'usuario_id' => ['required', 'integer'],
            'todos_del_cliente' => ['sometimes', 'boolean'],
        ]);

        $cambiados = $this->contratoService->asignarEjecutivo(
            $contrato,
            (int) $datos['usuario_id'],
            (bool) ($datos['todos_del_cliente'] ?? false),
            $request->user(),
        );

        return response()->json([
            'cambiados' => $cambiados,
            'contrato' => new ContratoResource($contrato->fresh()->load('valla', 'cliente', 'usuario')),
        ]);
    }

    public function show(Contrato $contrato)
    {
        return new ContratoResource($contrato->load('valla', 'cliente', 'usuario'));
    }

        public function finalizar(Request $request, Contrato $contrato)
    {
        $this->contratoService->verificarPropiedad($contrato, $request->user());

        $contrato = $this->contratoService->finalizarAntes($contrato);

        return new ContratoResource($contrato);
    }

    public function renovar(RenovarContratoRequest $request, Contrato $contrato)
    {
        $this->contratoService->verificarPropiedad($contrato, $request->user());

        $contrato = $this->contratoService->renovar($contrato, $request->validated());

        return new ContratoResource($contrato);
    }

    public function destroy(Request $request, Contrato $contrato)
    {
        $this->contratoService->verificarPropiedad($contrato, $request->user());

        $this->contratoService->eliminar($contrato);

        return response()->json(null, 204);
    }

        public function resumen(Request $request)
    {
        return response()->json($this->contratoService->resumen($request->user()));
    }

}
