<?php

namespace App\Services;

use App\Models\Configuracion;
use App\Models\Contrato;
use App\Models\ListaEspera;
use App\Models\Reserva;
use App\Models\SolicitudPortal;
use App\Models\Usuario;
use Carbon\CarbonInterface;

/**
 * "Mi día": lo que cada ejecutivo tiene que atender hoy, solo con lo que es suyo.
 * Todo se calcula al momento con el estado actual del sistema.
 */
class MiDiaService
{
    public function para(Usuario $usuario): array
    {
        $diasAviso = max(1, (int) (Configuracion::actual()->dias_aviso_vencimiento ?: 30));

        $contratos = Contrato::with('valla', 'cliente', 'contratoCliente')
            ->where('usuario_id', $usuario->id)
            ->where('estado', 'Activo')
            ->get();

        $reservas = Reserva::with('valla', 'cliente')
            ->where('usuario_id', $usuario->id)
            ->where('estado', 'Activa')
            ->orderBy('fecha_vencimiento')
            ->get();

        $renovar = $this->contratosPorRenovar($contratos, $diasAviso);

        $espera = ListaEspera::with('valla', 'cliente')
            ->where('usuario_id', $usuario->id)
            ->where('estado', 'Atendida')
            ->where('atendida_en', '>=', now()->subDays(7))
            ->whereHas('reserva', fn ($q) => $q->where('estado', 'Activa'))
            ->get();

        $solicitudes = SolicitudPortal::where('usuario_id', $usuario->id)->where('estado', 'Nueva')->latest()->get();

        return [
            'dias_aviso' => $diasAviso,
            'resumen' => [
                'clientes' => $contratos->pluck('cliente_id')->unique()->count(),
                'vallas' => $contratos->count(),
                'reservas' => $reservas->count(),
                'por_renovar' => count($renovar),
                'solicitudes' => $solicitudes->count(),
            ],
            'renovar' => $renovar,
            'reservas' => $reservas->map(fn (Reserva $r) => [
                'id' => $r->id,
                'valla' => $r->valla->codigo,
                'cliente' => $r->cliente->nombre,
                'vence' => $r->fecha_vencimiento->toDateString(),
                'dias' => $this->dias($r->fecha_vencimiento),
            ])->values()->all(),
            'espera' => $espera->map(fn (ListaEspera $e) => [
                'id' => $e->id,
                'valla' => $e->valla->codigo,
                'cliente' => $e->cliente->nombre,
                'reserva_id' => $e->reserva_id,
            ])->values()->all(),
            'solicitudes' => $solicitudes->map(fn (SolicitudPortal $s) => [
                'id' => $s->id,
                'codigo' => $s->codigo,
                'nombre' => $s->nombre,
                'dias_sin_atender' => (int) $s->created_at->startOfDay()->diffInDays(now()->startOfDay()),
            ])->values()->all(),
        ];
    }

    /** Contratos activos que ya vencieron o vencen pronto, agrupados por cliente (lo más urgente primero). */
    private function contratosPorRenovar($contratos, int $diasAviso): array
    {
        return $contratos
            ->filter(fn (Contrato $c) => $c->fecha_fin && $this->dias($c->fecha_fin) <= $diasAviso)
            ->groupBy('cliente_id')
            ->map(function ($lineas) {

                $vallas = $lineas->sortBy('fecha_fin')->map(fn (Contrato $c) => [
                    'contrato_id' => $c->id,
                    'valla' => $c->valla->codigo,
                    'fecha_fin' => $c->fecha_fin->toDateString(),
                    'dias' => $this->dias($c->fecha_fin),
                ])->values();

                $primero = $lineas->first();

                return [
                    'cliente_id' => $primero->cliente_id,
                    'cliente' => $primero->cliente->nombre,
                    'contrato' => $primero->contratoCliente?->codigo,
                    'dias' => $vallas->min('dias'),
                    'vallas' => $vallas->all(),
                ];

            })
            ->sortBy('dias')
            ->values()
            ->all();
    }

    private function dias(CarbonInterface $fecha): int
    {
        return (int) now()->startOfDay()->diffInDays($fecha->copy()->startOfDay(), false);
    }
}
