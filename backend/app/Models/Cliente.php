<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Cliente extends Model
{
    protected $fillable = ['nombre', 'cedula', 'telefono', 'correo', 'direccion', 'contacto_nombre', 'contacto_telefono', 'estado',
        'via_agencia', 'agencia_nombre', 'agencia_cedula', 'agencia_telefono', 'agencia_correo', 'agencia_direccion', 'agencia_contacto_nombre', 'agencia_contacto_telefono'];

    protected $casts = ['via_agencia' => 'boolean'];

    /** Datos que todo cliente debe tener completos para poder firmar un contrato. */
    public const CAMPOS_PARA_CONTRATO = ['cedula', 'telefono', 'correo', 'direccion'];

    /** Datos de la agencia que se necesitan cuando el cliente se maneja por agencia. */
    public const CAMPOS_AGENCIA_PARA_CONTRATO = ['agencia_nombre', 'agencia_cedula', 'agencia_telefono', 'agencia_correo', 'agencia_direccion'];

    public function datosCompletos(): bool
    {
        $campos = $this->via_agencia ? self::CAMPOS_AGENCIA_PARA_CONTRATO : self::CAMPOS_PARA_CONTRATO;

        foreach ($campos as $campo) {

            if (blank($this->{$campo})) {

                return false;

            }

        }

        return true;
    }

    public function reservas(): HasMany
    {
        return $this->hasMany(Reserva::class);
    }

    public function contratos(): HasMany
    {
        return $this->hasMany(Contrato::class);
    }
}
