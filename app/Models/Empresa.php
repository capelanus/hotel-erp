<?php

// app/Models/Empresa.php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Empresa extends Model
{
    protected $fillable = ['nombre', 'tipo_negocio', 'email', 'telefono', 'direccion', 'tablet_token'];

    protected static function booted(): void
    {
        static::creating(function (Empresa $empresa) {
            if (empty($empresa->tablet_token)) {
                $empresa->tablet_token = Str::random(32);
            }
        });
    }

    public function usuarios(): HasMany {
        return $this->hasMany(Usuario::class);
    }

    public function clientes(): HasMany {
        return $this->hasMany(Cliente::class);
    }

    public function ventas(): HasMany {
        return $this->hasMany(Venta::class);
    }

    public function habitaciones(): HasMany {
        return $this->hasMany(Habitacion::class);
    }

    public function estancias(): HasMany {
        return $this->hasMany(estancia::class);
    }
}
