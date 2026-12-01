<?php

namespace App\Services;

use App\Models\Cliente;
use App\Models\Bitacora;
use App\Models\Configuracion;
use App\Models\Contrato;
use App\Models\Reserva;
use App\Models\Usuario;
use App\Models\Valla;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ContratoService
{


        public function listar(?string $estado, Usuario $usuarioActual)
    {
        return Contrato::with('valla', 'cliente', 'usuario')
            ->when($estado, fn ($query) => $query->where('estado', $estado))
            ->when($usuarioActual->rol->nombre === 'Ejecutivo', fn ($query) => $query->where('usuario_id', $usuarioActual->id))
            ->latest('fecha_inicio')
            ->get();
    }

    public function crear(array $datos, Usuario $usuario): Contrato
    {
        return DB::transaction(function () use ($datos, $usuario) {

            $reserva = null;

            $datosCliente = $datos['cliente'] ?? [];

            if (!empty($datos['reserva_id'])) {

                $reserva = Reserva::with('valla', 'cliente')->findOrFail($datos['reserva_id']);

                $vallaId = $reserva->valla_id;

                $cliente = $this->completarCliente($reserva->cliente, $reserva->cliente->nombre, $datosCliente);

            } else {

                $vallaId = $datos['valla_id'];

                $clienteExistente = !empty($datos['cliente_id']) ? Cliente::findOrFail($datos['cliente_id']) : null;

                $cliente = $this->completarCliente($clienteExistente, $clienteExistente?->nombre ?? $datos['cliente_nombre'], $datosCliente);

            }

            // Se bloquea la fila de la valla para que dos personas no la alquilen a la vez
            $valla = Valla::lockForUpdate()->findOrFail($vallaId);

            $this->verificarVallaLibre($valla, $reserva);

            $fechaInicio = $datos['fecha_inicio'];

            $fechaFin = now()->parse($fechaInicio)->addMonths($datos['plazo_meses'])->toDateString();

            $contrato = Contrato::create([
                'reserva_id' => $reserva?->id,
                'valla_id' => $valla->id,
                'cliente_id' => $cliente->id,
                'usuario_id' => $usuario->id,
                'codigo' => $this->generarCodigo($valla, $fechaInicio),
                'monto_usd' => $datos['monto_usd'],
                'plazo_meses' => $datos['plazo_meses'],
                'fecha_inicio' => $fechaInicio,
                'fecha_fin' => $fechaFin,
                'estado' => 'Activo',
            ]);

            $valla->update(['estado' => 'Alquilada']);

            if ($reserva && $reserva->estado === 'Activa') {

                $reserva->update(['estado' => 'Convertida']);

            }

            return $contrato->load('valla', 'cliente', 'usuario');

        });
    }

    /** Ejecutivos activos para elegir en la pantalla de asignación. */
    public function ejecutivos()
    {
        return Usuario::query()
            ->where(fn ($q) => $q->whereHas('rol', fn ($r) => $r->where('nombre', 'Ejecutivo'))->orWhere('tambien_ejecutivo', true))
            ->where('estado', 'Activo')
            ->orderBy('nombre')
            ->get(['id', 'nombre']);
    }

    /**
     * Asigna el ejecutivo de un contrato; con $todosDelCliente también a los demás contratos de ese cliente.
     * Devuelve cuántos contratos se cambiaron.
     */
    public function asignarEjecutivo(Contrato $contrato, int $ejecutivoId, bool $todosDelCliente, Usuario $quien): int
    {
        $ejecutivo = Usuario::whereKey($ejecutivoId)
            ->where('estado', 'Activo')
            ->where(fn ($q) => $q->whereHas('rol', fn ($r) => $r->where('nombre', 'Ejecutivo'))->orWhere('tambien_ejecutivo', true))
            ->first();

        if (! $ejecutivo) {

            throw ValidationException::withMessages([
                'usuario_id' => ['Elige un ejecutivo activo.'],
            ]);

        }

        $cambiados = Contrato::query()
            ->when($todosDelCliente, fn ($q) => $q->where('cliente_id', $contrato->cliente_id), fn ($q) => $q->whereKey($contrato->id))
            ->update(['usuario_id' => $ejecutivo->id]);

        Bitacora::create([
            'usuario_id' => $quien->id,
            'modulo' => 'Contratos',
            'accion' => 'Asignacion de ejecutivo',
            'descripcion' => "{$cambiados} contrato(s) de {$contrato->cliente->nombre} asignados a {$ejecutivo->nombre}",
        ]);

        return $cambiados;
    }

    public function finalizarAntes(Contrato $contrato): Contrato
    {
        if ($contrato->estado !== 'Activo') {

            throw ValidationException::withMessages([
                'estado' => ['Solo se pueden finalizar contratos activos.'],
            ]);

        }

        $contrato->update(['estado' => 'Finalizado']);

        $contrato->valla->update(['estado' => 'Disponible']);

        return $contrato->load('valla', 'cliente', 'usuario');
    }

    public function renovar(Contrato $contrato, array $datos): Contrato
    {
        $valla = Valla::lockForUpdate()->findOrFail($contrato->valla_id);

        // Un contrato finalizado solo se puede renovar si la valla sigue libre
        if ($contrato->estado !== 'Activo' && $valla->estado !== 'Disponible') {

            throw ValidationException::withMessages([
                'estado' => ["La valla {$valla->codigo} ya no está disponible ({$valla->estado}). Crea un contrato nuevo cuando se libere."],
            ]);

        }

        $fechaFin = now()->parse($datos['fecha_inicio'])->addMonths($datos['plazo_meses'])->toDateString();

        $contrato->update([
            'plazo_meses' => $datos['plazo_meses'],
            'fecha_inicio' => $datos['fecha_inicio'],
            'fecha_fin' => $fechaFin,
            'monto_usd' => $datos['monto_usd'] ?? $contrato->monto_usd,
            'estado' => 'Activo',
            'indefinido' => false,
        ]);

        $contrato->valla->update(['estado' => 'Alquilada']);

        return $contrato->load('valla', 'cliente', 'usuario');
    }

        public function verificarPropiedad(Contrato $contrato, Usuario $usuarioActual): void
    {
        if ($usuarioActual->soloGestionaLoPropio() && $contrato->usuario_id !== $usuarioActual->id) {

            throw ValidationException::withMessages([
                'contrato' => ['No tenés permiso sobre este contrato.'],
            ]);

        }

    }

    public function eliminar(Contrato $contrato): void
    {
        if (!$contrato->puedeEliminarse()) {

            throw ValidationException::withMessages([
                'estado' => ['Solo se puede eliminar un contrato cuyo plazo ya finalizó.'],
            ]);

        }

        $contrato->delete();

    }

    public function vencerContratosExpirados(): int
    {
        $contratos = Contrato::where('estado', 'Activo')
            ->whereDate('fecha_fin', '<', now()->toDateString())
            ->get();

        foreach ($contratos as $contrato) {

            $contrato->update(['estado' => 'Finalizado']);

            if ($contrato->valla->estado === 'Alquilada') {

                $contrato->valla->update(['estado' => 'Disponible']);

            }

        }

        return $contratos->count();
    }

        public function resumen(Usuario $usuarioActual): array
    {
        $base = Contrato::query()
            ->when($usuarioActual->rol->nombre === 'Ejecutivo', fn ($query) => $query->where('usuario_id', $usuarioActual->id));

        return [
            // Se cuentan clientes (un contrato por cliente); las vallas van aparte
            'activos' => (clone $base)->where('estado', 'Activo')->distinct()->count('cliente_id'),
            'finalizados' => (clone $base)->where('estado', 'Finalizado')
                ->whereNotIn('cliente_id', (clone $base)->where('estado', 'Activo')->select('cliente_id'))
                ->distinct()->count('cliente_id'),
            'total' => (clone $base)->distinct()->count('cliente_id'),
            'vallas_activas' => (clone $base)->where('estado', 'Activo')->count(),
            'por_vencer' => (clone $base)->where('estado', 'Activo')
                ->whereBetween('fecha_fin', [now()->toDateString(), now()->addDays(Configuracion::actual()->dias_aviso_vencimiento)->toDateString()])
                ->distinct()->count('cliente_id'),
            'monto_activo' => (float) (clone $base)->where('estado', 'Activo')->sum('monto_usd'),
        ];
    }

    /**
     * Todo contrato debe llevar los datos completos del cliente.
     * Toma lo enviado en el formulario y, si falta algo, lo que el cliente ya tenga guardado.
     * Si el cliente aún no existe, lo crea (o reutiliza el que ya tenga esa cédula).
     */
    private function completarCliente(?Cliente $cliente, string $nombre, array $enviados): Cliente
    {
        $viaAgencia = array_key_exists('via_agencia', $enviados)
            ? filter_var($enviados['via_agencia'], FILTER_VALIDATE_BOOLEAN)
            : (bool) ($cliente?->via_agencia ?? false);

        // Cliente que se maneja por agencia: el contrato lleva los datos de la agencia, no los del cliente
        if ($viaAgencia) {

            return $this->completarAgencia($cliente, $nombre, $enviados);

        }

        $etiquetas = [
            'cedula' => 'Falta la cédula del cliente.',
            'telefono' => 'Falta el teléfono del cliente.',
            'correo' => 'Falta el correo del cliente.',
            'direccion' => 'Falta la dirección del cliente.',
        ];

        $final = [];

        $errores = [];

        foreach ($etiquetas as $campo => $mensaje) {

            $valor = trim((string) ($enviados[$campo] ?? ''));

            $final[$campo] = $valor !== '' ? $valor : trim((string) ($cliente?->{$campo} ?? ''));

            if ($final[$campo] === '') {

                $errores["cliente.{$campo}"] = [$mensaje];

            }

        }

        if (!empty($errores)) {

            throw ValidationException::withMessages($errores);

        }

        $conMismaCedula = Cliente::where('cedula', $final['cedula'])
            ->when($cliente, fn ($query) => $query->where('id', '!=', $cliente->id))
            ->first();

        if ($conMismaCedula && $cliente) {

            throw ValidationException::withMessages([
                'cliente.cedula' => ["Ya existe otro cliente registrado con esa cédula ({$conMismaCedula->nombre})."],
            ]);

        }

        // Cliente nuevo cuya cédula ya existe: se reutiliza el registro, sin duplicarlo
        $cliente = $cliente ?? $conMismaCedula;

        if ($cliente) {

            $cliente->update($final + ['via_agencia' => false]);

            return $cliente;

        }

        return Cliente::create(array_merge($final, [
            'nombre' => $nombre,
            'estado' => 'Activo',
        ]));
    }

    /** Contrato de un cliente que va por agencia: se exigen los datos de la agencia. */
    private function completarAgencia(?Cliente $cliente, string $nombre, array $enviados): Cliente
    {
        $etiquetas = [
            'agencia_nombre' => 'Falta el nombre de la agencia.',
            'agencia_cedula' => 'Falta la cédula de la agencia.',
            'agencia_telefono' => 'Falta el teléfono de la agencia.',
            'agencia_correo' => 'Falta el correo de la agencia.',
            'agencia_direccion' => 'Falta la dirección de la agencia.',
        ];

        $final = [];

        $errores = [];

        foreach ($etiquetas as $campo => $mensaje) {

            $valor = trim((string) ($enviados[$campo] ?? ''));

            $final[$campo] = $valor !== '' ? $valor : trim((string) ($cliente?->{$campo} ?? ''));

            if ($final[$campo] === '') {

                $errores["cliente.{$campo}"] = [$mensaje];

            }

        }

        if (!empty($errores)) {

            throw ValidationException::withMessages($errores);

        }

        foreach (['agencia_contacto_nombre', 'agencia_contacto_telefono'] as $extra) {

            if (!empty($enviados[$extra])) {

                $final[$extra] = trim((string) $enviados[$extra]);

            }

        }

        $final['via_agencia'] = true;

        if ($cliente) {

            $cliente->update($final);

            return $cliente;

        }

        return Cliente::create(array_merge($final, [
            'nombre' => $nombre,
            'estado' => 'Activo',
        ]));
    }

    /**
     * Sin reserva: la valla debe estar Disponible.
     * Con reserva: la reserva debe estar Activa y la valla Reservada (o Disponible).
     */
    private function verificarVallaLibre(Valla $valla, ?Reserva $reserva): void
    {
        if ($reserva) {

            if ($reserva->estado !== 'Activa') {

                throw ValidationException::withMessages([
                    'reserva_id' => ['Esta reserva ya no está activa, no se puede convertir en contrato.'],
                ]);

            }

            if (!in_array($valla->estado, ['Reservada', 'Disponible'], true)) {

                throw ValidationException::withMessages([
                    'valla_id' => ["La valla {$valla->codigo} no está disponible ({$valla->estado})."],
                ]);

            }

            return;

        }

        if ($valla->estado !== 'Disponible') {

            throw ValidationException::withMessages([
                'valla_id' => ["La valla {$valla->codigo} no está disponible ({$valla->estado})."],
            ]);

        }
    }

    // CT-{valla}-{mes}-{año}; si ya existe (otra contratación de la misma valla ese mes) se agrega -2, -3...
    private function generarCodigo(Valla $valla, string $fechaInicio): string
    {
        $fecha = now()->parse($fechaInicio);

        $base = mb_substr("CT-{$valla->codigo}-{$fecha->format('m')}-{$fecha->format('y')}", 0, 26);

        $codigo = $base;

        $n = 2;

        while (Contrato::where('codigo', $codigo)->exists()) {

            $codigo = "{$base}-{$n}";

            $n++;

        }

        return $codigo;
    }
}
