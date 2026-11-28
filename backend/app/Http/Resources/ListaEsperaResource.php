<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class ListaEsperaResource extends JsonResource
{
    public function toArray($request): array
    {
        $valla = $this->valla;

        // Fecha en que se espera que la valla quede libre
        $liberacion = $valla->contratoActivo?->fecha_fin
            ?? $valla->reservaActiva?->fecha_vencimiento
            ?? $valla->ocupada_hasta;

        return [
            'id' => $this->id,
            'estado' => $this->estado,
            'posicion' => $this->posicion ?? null,
            'nota' => $this->nota,
            'creada_en' => $this->created_at?->format('Y-m-d'),
            'atendida_en' => $this->atendida_en?->format('Y-m-d'),
            'aviso_previo_en' => $this->aviso_previo_en?->format('Y-m-d'),
            'reserva_id' => $this->reserva_id,
            'valla' => [
                'id' => $valla->id,
                'codigo' => $valla->codigo,
                'referencia' => $valla->referencia,
                'estado' => $valla->estado,
                'libre_desde' => $liberacion?->format('Y-m-d'),
            ],
            'cliente' => [
                'id' => $this->cliente->id,
                'nombre' => $this->cliente->nombre,
                'telefono' => $this->cliente->telefono,
                'correo' => $this->cliente->correo,
            ],
            'usuario' => [
                'id' => $this->usuario->id,
                'nombre' => $this->usuario->nombre,
            ],
        ];
    }
}
