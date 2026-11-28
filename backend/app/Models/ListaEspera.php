<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ListaEspera extends Model
{
    protected $table = 'lista_espera';

    protected $fillable = [
        'valla_id', 'cliente_id', 'usuario_id', 'estado', 'nota',
        'reserva_id', 'atendida_en', 'aviso_previo_en',
    ];

    protected $casts = [
        'atendida_en' => 'datetime',
        'aviso_previo_en' => 'datetime',
    ];

    public function valla(): BelongsTo
    {
        return $this->belongsTo(Valla::class);
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class);
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class);
    }

    public function reserva(): BelongsTo
    {
        return $this->belongsTo(Reserva::class);
    }
}
