<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;

// Este modelo reemplaza al "User" por defecto de Laravel.
// Ver README.md para el cambio necesario en config/auth.php.
class Usuario extends Authenticatable
{
    use HasApiTokens;

    protected $table = 'usuarios';

    protected $fillable = ['rol_id', 'nombre', 'correo', 'password', 'estado', 'turno_portal', 'tambien_ejecutivo'];

    protected $hidden = ['password'];

    // Laravel usa "email" internamente para auth; se mapea a "correo".
    public function getAuthPasswordName(): string
    {
        return 'password';
    }

    /** ¿Puede vender (crear reservas y contratos)? Administrador Sistema, Ejecutivo, o administrador/dueño marcado como "también ejecutivo". */
    public function vende(): bool
    {
        return in_array($this->rol?->nombre, ['Administrador Sistema', 'Ejecutivo'], true)
            || ($this->tambien_ejecutivo && in_array($this->rol?->nombre, ['Administrador Empresa', 'Dueño'], true));
    }

    /** Quien vende pero no es Administrador Sistema solo modifica lo suyo (puede ver todo). */
    public function soloGestionaLoPropio(): bool
    {
        return $this->vende() && $this->rol?->nombre !== 'Administrador Sistema';
    }

    public function rol(): BelongsTo
    {
        return $this->belongsTo(Rol::class);
    }

    public function reservas(): HasMany
    {
        return $this->hasMany(Reserva::class);
    }

    public function contratos(): HasMany
    {
        return $this->hasMany(Contrato::class);
    }

    public function bitacora(): HasMany
    {
        return $this->hasMany(Bitacora::class);
    }
}
