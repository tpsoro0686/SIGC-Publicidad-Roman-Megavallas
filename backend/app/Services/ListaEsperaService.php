<?php

namespace App\Services;

use App\Mail\ListaEsperaAvisoMail;
use App\Mail\ListaEsperaReservadaMail;
use App\Models\Bitacora;
use App\Models\Cliente;
use App\Models\Configuracion;
use App\Models\ListaEspera;
use App\Models\Usuario;
use App\Models\Valla;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

// Clientes interesados en una valla que hoy está ocupada o reservada.
// Cuando la valla queda Disponible, se reserva sola para el primero de la fila.
class ListaEsperaService
{
    public function __construct(private ReservaService $reservaService)
    {
    }

    public function listar(?string $estado, ?int $vallaId, bool $soloMias, Usuario $usuarioActual)
    {
        $entradas = ListaEspera::with('valla.contratoActivo', 'valla.reservaActiva', 'cliente', 'usuario')
            ->when($estado, fn ($q) => $q->where('estado', $estado))
            ->when($vallaId, fn ($q) => $q->where('valla_id', $vallaId))
            ->when($soloMias, fn ($q) => $q->where('usuario_id', $usuarioActual->id))
            ->orderBy('valla_id')
            ->orderBy('id')
            ->get();

        // Posición de cada cliente en la fila de su valla (solo los que siguen en espera)
        $posiciones = ListaEspera::where('estado', 'En espera')
            ->whereIn('valla_id', $entradas->pluck('valla_id')->unique())
            ->orderBy('id')
            ->get(['id', 'valla_id'])
            ->groupBy('valla_id')
            ->map(fn ($grupo) => $grupo->pluck('id')->values()->flip());

        return $entradas->each(function (ListaEspera $entrada) use ($posiciones) {
            $indice = $posiciones[$entrada->valla_id][$entrada->id] ?? null;
            $entrada->setAttribute('posicion', $indice === null ? null : $indice + 1);
        });
    }

    public function agregar(array $datos, Usuario $usuario): ListaEspera
    {
        $valla = Valla::findOrFail($datos['valla_id']);

        if ($valla->estado === 'Disponible') {
            throw ValidationException::withMessages([
                'valla_id' => ['Esta valla está Disponible: puedes reservarla directamente, no necesita lista de espera.'],
            ]);
        }

        if (! in_array($valla->estado, ['Alquilada', 'Reservada'], true)) {
            throw ValidationException::withMessages([
                'valla_id' => ["La valla está en estado {$valla->estado}; solo se puede esperar una valla Alquilada o Reservada."],
            ]);
        }

        $cliente = $this->resolverCliente($datos);

        $yaEsperando = ListaEspera::where('valla_id', $valla->id)
            ->where('cliente_id', $cliente->id)
            ->where('estado', 'En espera')
            ->exists();

        if ($yaEsperando) {
            throw ValidationException::withMessages([
                'cliente_correo' => ["Este cliente ya está en la lista de espera de la valla {$valla->codigo}."],
            ]);
        }

        $entrada = ListaEspera::create([
            'valla_id' => $valla->id,
            'cliente_id' => $cliente->id,
            'usuario_id' => $usuario->id,
            'estado' => 'En espera',
            'nota' => $datos['nota'] ?? null,
        ]);

        $this->bitacora($usuario, 'Cliente agregado a lista de espera', "Valla {$valla->codigo} - {$cliente->nombre}");

        return $entrada->load('valla.contratoActivo', 'valla.reservaActiva', 'cliente', 'usuario');
    }

    public function cancelar(ListaEspera $entrada, Usuario $usuario): ListaEspera
    {
        if ($entrada->estado !== 'En espera') {
            throw ValidationException::withMessages([
                'estado' => ['Solo se puede quitar a quien sigue en espera.'],
            ]);
        }

        if ($usuario->rol->nombre === 'Ejecutivo' && $entrada->usuario_id !== $usuario->id) {
            throw ValidationException::withMessages([
                'estado' => ['Solo el ejecutivo a cargo (o un administrador) puede quitar a este cliente de la lista.'],
            ]);
        }

        $entrada->update(['estado' => 'Cancelada']);

        $entrada->loadMissing('valla', 'cliente');

        $this->bitacora($usuario, 'Cliente quitado de lista de espera', "Valla {$entrada->valla->codigo} - {$entrada->cliente->nombre}");

        return $entrada->load('valla.contratoActivo', 'valla.reservaActiva', 'cliente', 'usuario');
    }

    // La valla acaba de quedar Disponible: se reserva para el primero de la fila.
    public function atenderLiberada(Valla $valla): ?ListaEspera
    {
        $entrada = ListaEspera::with('cliente', 'usuario')
            ->where('valla_id', $valla->id)
            ->where('estado', 'En espera')
            ->orderBy('id')
            ->first();

        if (! $entrada || ! $entrada->usuario) {
            return null;
        }

        try {
            $reserva = $this->reservaService->crear([
                'valla_id' => $valla->id,
                'cliente_id' => $entrada->cliente_id,
            ], $entrada->usuario);
        }
        catch (\Throwable $error) {
            report($error);

            return null;
        }

        $entrada->update([
            'estado' => 'Atendida',
            'reserva_id' => $reserva->id,
            'atendida_en' => now(),
        ]);

        $this->bitacora($entrada->usuario, 'Reserva automática desde lista de espera', "Valla {$valla->codigo} - {$entrada->cliente->nombre}");

        $this->enviarCorreo($entrada->usuario, new ListaEsperaReservadaMail($entrada->fresh(['valla', 'cliente', 'usuario']), $reserva));

        return $entrada;
    }

    // Aviso previo: faltan pocos días para que termine la ocupación y hay alguien esperando.
    public function enviarAvisosPrevios(): int
    {
        $dias = max(1, (int) (Configuracion::actual()->dias_aviso_lista_espera ?: 7));

        $enviados = 0;

        $vallaIds = ListaEspera::where('estado', 'En espera')->distinct()->pluck('valla_id');

        Valla::with('contratoActivo')->whereIn('id', $vallaIds)->where('estado', 'Alquilada')->get()
            ->each(function (Valla $valla) use ($dias, &$enviados) {

                $fin = $valla->contratoActivo?->fecha_fin ?? $valla->ocupada_hasta;

                if (! $fin) {
                    return;
                }

                $faltan = (int) now()->startOfDay()->diffInDays($fin, false);

                if ($faltan < 0 || $faltan > $dias) {
                    return;
                }

                $primero = ListaEspera::with('cliente', 'usuario')
                    ->where('valla_id', $valla->id)
                    ->where('estado', 'En espera')
                    ->orderBy('id')
                    ->first();

                if (! $primero || $primero->aviso_previo_en || ! $primero->usuario) {
                    return;
                }

                if ($this->enviarCorreo($primero->usuario, new ListaEsperaAvisoMail($primero, $valla, $fin, $faltan))) {
                    $primero->update(['aviso_previo_en' => now()]);
                    $enviados++;
                }
            });

        return $enviados;
    }

    private function resolverCliente(array $datos): Cliente
    {
        $correo = mb_strtolower(trim((string) $datos['cliente_correo']));

        $existente = Cliente::whereRaw('lower(correo) = ?', [$correo])->first();

        if ($existente) {
            return $existente;
        }

        return Cliente::create([
            'nombre' => $datos['cliente_nombre'],
            'cedula' => null,
            'telefono' => $datos['cliente_telefono'],
            'correo' => $correo,
            'estado' => 'Activo',
        ]);
    }

    private function enviarCorreo(Usuario $destino, $mailable): bool
    {
        if (! Configuracion::actual()->notificaciones_activas || ! $destino->correo) {
            return false;
        }

        try {
            Mail::to([['email' => $destino->correo, 'name' => $destino->nombre]])->send($mailable);

            return true;
        }
        catch (\Throwable $error) {
            report($error);

            return false;
        }
    }

    private function bitacora(Usuario $usuario, string $accion, string $descripcion): void
    {
        Bitacora::create([
            'usuario_id' => $usuario->id,
            'modulo' => 'Lista de espera',
            'accion' => $accion,
            'descripcion' => $descripcion,
        ]);
    }
}
