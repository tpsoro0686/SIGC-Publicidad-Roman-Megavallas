<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** El contrato de un cliente: agrupa todas sus vallas (cada valla es una línea con sus fechas). */
class ContratoCliente extends Model
{
    protected $table = 'contratos_cliente';

    protected $fillable = ['cliente_id', 'codigo'];

    public static function paraCliente(int $clienteId): self
    {
        $grupo = self::firstOrCreate(['cliente_id' => $clienteId]);

        if (! $grupo->codigo) {

            $grupo->update(['codigo' => sprintf('CC-%04d', $grupo->id)]);

        }

        return $grupo;
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class);
    }

    public function lineas(): HasMany
    {
        return $this->hasMany(Contrato::class, 'contrato_cliente_id');
    }
}
