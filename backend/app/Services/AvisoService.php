<?php

namespace App\Services;

use App\Models\AvisoLeido;
use App\Models\Configuracion;
use App\Models\Contrato;
use App\Models\ListaEspera;
use App\Models\PagoPortal;
use App\Models\Reserva;
use App\Models\SolicitudPortal;
use App\Models\Usuario;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Centro de avisos (la campanita).
 *
 * Los avisos NO se guardan: se calculan al momento con el estado actual del sistema,
 * así nunca quedan desactualizados (si el problema se resuelve, el aviso desaparece solo).
 * Solo se guarda cuáles avisos ya marcó como leídos cada usuario.
 */
class AvisoService
{
    private const URGENCIAS = ['alta' => 3, 'media' => 2, 'baja' => 1];

    private const MAXIMO = 60;

    /** @return array{no_leidos:int,total:int,items:array<int,array<string,mixed>>} */
    public function listar(Usuario $usuario): array
    {
        $leidas = AvisoLeido::where('usuario_id', $usuario->id)->pluck('clave')->flip();

        $items = $this->calcular($usuario)
            ->map(function (array $aviso) use ($leidas) {
                unset($aviso['orden']);

                return $aviso + ['leido' => $leidas->has($aviso['clave'])];
            })
            ->values();

        return [
            'no_leidos' => $items->where('leido', false)->count(),
            'total' => $items->count(),
            'items' => $items->take(self::MAXIMO)->all(),
        ];
    }

    public function marcarLeidos(Usuario $usuario, array $claves): void
    {
        foreach (array_unique($claves) as $clave) {
            AvisoLeido::firstOrCreate(['usuario_id' => $usuario->id, 'clave' => $clave]);
        }
    }

    public function marcarTodos(Usuario $usuario): void
    {
        $this->marcarLeidos($usuario, $this->calcular($usuario)->pluck('clave')->all());
    }

    /** Borra las marcas de leído viejas (los avisos ya no existen). */
    public function limpiarAntiguos(): int
    {
        return AvisoLeido::where('created_at', '<', now()->subDays(60))->delete();
    }

    /** Avisos vigentes del usuario, ordenados por urgencia (lo más urgente primero). */
    public function calcular(Usuario $usuario): Collection
    {
        $rol = $usuario->rol?->nombre;
        $esEjecutivo = $rol === 'Ejecutivo';
        $soloContable = $rol === 'Contable';
        $puedeActuar = in_array($rol, ['Administrador Sistema', 'Ejecutivo'], true);

        $avisos = collect();

        if (! $soloContable) {
            $avisos = $avisos
                ->merge($this->reservasPorVencer($esEjecutivo ? $usuario->id : null, $puedeActuar))
                ->merge($this->reservasVencidas($esEjecutivo ? $usuario->id : null))
                ->merge($this->listaEsperaAtendida($esEjecutivo ? $usuario->id : null, $puedeActuar))
                ->merge($this->listaEsperaProxima($esEjecutivo ? $usuario->id : null))
                ->merge($this->solicitudesNuevas($esEjecutivo ? $usuario->id : null));
        }

        $avisos = $avisos
            ->merge($this->contratosPorVencer($esEjecutivo ? $usuario->id : null, $puedeActuar))
            ->merge($this->pagos($esEjecutivo ? $usuario->id : null));

        return $avisos
            ->sort(function (array $a, array $b) {
                return [self::URGENCIAS[$b['urgencia']], $a['orden']] <=> [self::URGENCIAS[$a['urgencia']], $b['orden']];
            })
            ->values();
    }

    private function reservasPorVencer(?int $usuarioId, bool $puedeActuar): Collection
    {
        return Reserva::with('valla', 'cliente', 'usuario')
            ->where('estado', 'Activa')
            ->whereDate('fecha_vencimiento', '<=', now()->addDays(2)->toDateString())
            ->when($usuarioId, fn ($q) => $q->where('usuario_id', $usuarioId))
            ->get()
            ->map(function (Reserva $reserva) use ($puedeActuar) {
                $dias = $this->dias($reserva->fecha_vencimiento);
                $cuando = match (true) {
                    $dias <= 0 => 'vence hoy',
                    $dias === 1 => 'vence mañana',
                    default => "vence en {$dias} días",
                };

                return $this->aviso(
                    "reserva-vence:{$reserva->id}:{$reserva->fecha_vencimiento->toDateString()}",
                    'reserva_por_vencer',
                    $dias <= 1 ? 'alta' : 'media',
                    "La reserva de {$reserva->valla->codigo} {$cuando}",
                    "Cliente: {$reserva->cliente->nombre} · Ejecutivo: {$reserva->usuario->nombre}",
                    $reserva->fecha_vencimiento,
                    $puedeActuar
                        ? "../reservas/reservas.html?convertir={$reserva->id}"
                        : '../reservas/reservas.html',
                    $puedeActuar ? [
                        ['tipo' => 'convertir', 'etiqueta' => 'Convertir en contrato', 'url' => "../reservas/reservas.html?convertir={$reserva->id}"],
                        ['tipo' => 'liberar', 'etiqueta' => 'Liberar valla', 'reserva_id' => $reserva->id],
                    ] : [],
                );
            });
    }

    private function reservasVencidas(?int $usuarioId): Collection
    {
        return Reserva::with('valla', 'cliente', 'usuario')
            ->where('estado', 'Vencida')
            ->whereDate('fecha_vencimiento', '>=', now()->subDays(3)->toDateString())
            ->when($usuarioId, fn ($q) => $q->where('usuario_id', $usuarioId))
            ->get()
            ->map(fn (Reserva $reserva) => $this->aviso(
                "reserva-vencida:{$reserva->id}",
                'reserva_vencida',
                'media',
                "La reserva de {$reserva->valla->codigo} venció",
                "La valla volvió a estar disponible. Cliente: {$reserva->cliente->nombre}",
                $reserva->fecha_vencimiento,
                "../vallas/vallas.html?valla={$reserva->valla_id}",
            ));
    }

    private function contratosPorVencer(?int $usuarioId, bool $puedeActuar): Collection
    {
        $diasAviso = max(1, (int) (Configuracion::actual()->dias_aviso_vencimiento ?: 30));

        return Contrato::with('valla', 'cliente', 'usuario')
            ->where('estado', 'Activo')
            ->whereDate('fecha_fin', '<=', now()->addDays($diasAviso)->toDateString())
            ->when($usuarioId, fn ($q) => $q->where('usuario_id', $usuarioId))
            ->get()
            ->map(function (Contrato $contrato) use ($puedeActuar) {
                $dias = $this->dias($contrato->fecha_fin);
                $cuando = match (true) {
                    $dias <= 0 => 'termina hoy',
                    $dias === 1 => 'termina mañana',
                    default => "termina en {$dias} días",
                };

                return $this->aviso(
                    "contrato-vence:{$contrato->id}:{$contrato->fecha_fin->toDateString()}",
                    'contrato_por_vencer',
                    $dias <= 7 ? 'alta' : ($dias <= 15 ? 'media' : 'baja'),
                    "El contrato de {$contrato->valla->codigo} {$cuando}",
                    "Cliente: {$contrato->cliente->nombre} · Ejecutivo: ".($contrato->usuario?->nombre ?? 'sin asignar'),
                    $contrato->fecha_fin,
                    "../contratos/contratos.html?ver={$contrato->id}",
                    $puedeActuar ? [
                        ['tipo' => 'renovar', 'etiqueta' => 'Renovar contrato', 'url' => "../contratos/contratos.html?renovar={$contrato->id}"],
                    ] : [],
                );
            });
    }

    // La valla se liberó y se reservó sola para el primero de la lista de espera (mientras siga sin convertirse).
    private function listaEsperaAtendida(?int $usuarioId, bool $puedeActuar): Collection
    {
        return ListaEspera::with('valla', 'cliente', 'usuario', 'reserva')
            ->where('estado', 'Atendida')
            ->where('atendida_en', '>=', now()->subDays(7))
            ->whereHas('reserva', fn ($q) => $q->where('estado', 'Activa'))
            ->when($usuarioId, fn ($q) => $q->where('usuario_id', $usuarioId))
            ->get()
            ->map(fn (ListaEspera $entrada) => $this->aviso(
                "espera-atendida:{$entrada->id}",
                'lista_espera_reservada',
                'alta',
                "{$entrada->valla->codigo} se liberó y quedó reservada para {$entrada->cliente->nombre}",
                "Cliente de la lista de espera · Ejecutivo: {$entrada->usuario->nombre}",
                $entrada->atendida_en,
                $puedeActuar ? "../reservas/reservas.html?convertir={$entrada->reserva_id}" : '../reservas/reservas.html',
                $puedeActuar ? [
                    ['tipo' => 'convertir', 'etiqueta' => 'Convertir en contrato', 'url' => "../reservas/reservas.html?convertir={$entrada->reserva_id}"],
                    ['tipo' => 'liberar', 'etiqueta' => 'Liberar valla', 'reserva_id' => $entrada->reserva_id],
                ] : [],
            ));
    }

    // Ya se avisó que la valla se va a liberar pronto y hay alguien esperando.
    private function listaEsperaProxima(?int $usuarioId): Collection
    {
        return ListaEspera::with('valla', 'cliente', 'usuario')
            ->where('estado', 'En espera')
            ->whereNotNull('aviso_previo_en')
            ->where('aviso_previo_en', '>=', now()->subDays(10))
            ->when($usuarioId, fn ($q) => $q->where('usuario_id', $usuarioId))
            ->get()
            ->map(fn (ListaEspera $entrada) => $this->aviso(
                "espera-pronto:{$entrada->id}",
                'lista_espera_pronto',
                'media',
                "{$entrada->valla->codigo} se libera pronto: {$entrada->cliente->nombre} está en espera",
                "Avísale al cliente · Ejecutivo: {$entrada->usuario->nombre}",
                $entrada->aviso_previo_en,
                "../vallas/vallas.html?valla={$entrada->valla_id}",
            ));
    }

    private function solicitudesNuevas(?int $usuarioId): Collection
    {
        return SolicitudPortal::query()
            ->where('estado', 'Nueva')
            ->when($usuarioId, fn ($q) => $q->where('usuario_id', $usuarioId))
            ->get()
            ->map(fn (SolicitudPortal $solicitud) => $this->aviso(
                "solicitud:{$solicitud->id}",
                'solicitud_nueva',
                $solicitud->created_at->lt(now()->subDay()) ? 'alta' : 'media',
                "Solicitud nueva del portal: {$solicitud->nombre}",
                "Código {$solicitud->codigo}"
                    .($solicitud->created_at->lt(now()->subDay()) ? ' · lleva más de un día sin atender' : ''),
                $solicitud->created_at,
                "../solicitudes/solicitudes.html?ver={$solicitud->id}",
            ));
    }

    private function pagos(?int $usuarioId): Collection
    {
        return PagoPortal::with('solicitud')
            ->where(function ($q) {
                $q->where(fn ($p) => $p->where('estado', 'Pagado')->where('pagado_en', '>=', now()->subDays(7)))
                    ->orWhere(fn ($p) => $p->where('estado', 'Fallido')->where('updated_at', '>=', now()->subDays(3)));
            })
            ->when($usuarioId, fn ($q) => $q->whereHas('solicitud', fn ($s) => $s->where('usuario_id', $usuarioId)))
            ->get()
            ->filter(fn (PagoPortal $pago) => $pago->solicitud)
            ->map(function (PagoPortal $pago) {
                $pagado = $pago->estado === 'Pagado';
                $monto = number_format((float) $pago->monto, 2).' '.($pago->moneda ?? '');

                return $this->aviso(
                    "pago:{$pago->id}:{$pago->estado}",
                    $pagado ? 'pago_recibido' : 'pago_fallido',
                    $pagado ? 'baja' : 'media',
                    $pagado ? "Pago recibido de {$pago->solicitud->nombre}" : "Pago fallido de {$pago->solicitud->nombre}",
                    "{$monto} · Solicitud {$pago->solicitud->codigo}",
                    $pagado ? ($pago->pagado_en ?? $pago->updated_at) : $pago->updated_at,
                    "../solicitudes/solicitudes.html?ver={$pago->solicitud_portal_id}",
                );
            });
    }

    private function dias(CarbonInterface $fecha): int
    {
        return (int) now()->startOfDay()->diffInDays($fecha->copy()->startOfDay(), false);
    }

    private function aviso(string $clave, string $tipo, string $urgencia, string $titulo, string $detalle, CarbonInterface $fecha, string $url, array $acciones = []): array
    {
        // "orden": lo que ocurre más pronto (o más reciente) sale primero dentro de la misma urgencia.
        $futuro = in_array($tipo, ['reserva_por_vencer', 'contrato_por_vencer'], true);

        return [
            'clave' => $clave,
            'tipo' => $tipo,
            'urgencia' => $urgencia,
            'titulo' => $titulo,
            'detalle' => $detalle,
            'fecha' => $fecha->toIso8601String(),
            'url' => $url,
            'acciones' => $acciones,
            'orden' => $futuro ? $fecha->timestamp : -$fecha->timestamp,
        ];
    }
}
