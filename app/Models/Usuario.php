<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class Usuario extends Authenticatable
{
    /** Roles que administran Sala de Eventos (ven dinero, contactos y editan). */
    public const ROLES_CASA_LLAMA = ['admin', 'casallama'];

    public const ROL_CASA_LLAMA = 'casallama';

    public function esCasaLlama(): bool
    {
        return $this->rol === self::ROL_CASA_LLAMA;
    }

    use HasApiTokens, Notifiable;

    protected $table = 'usuarios';

    protected $fillable = [
        'nombre',
        'email',
        'password',
        'rol',
        'empresa_id',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];
    public function reservasRecepcionadas()
    {
        return $this->hasMany(estancia::class, 'recepcionista_id');
    }
    public function turnos()
    {
        return $this->hasMany(Turno::class);
    }
    public function empresa()
    {
        return $this->belongsTo(Empresa::class, 'empresa_id');
    }
}
