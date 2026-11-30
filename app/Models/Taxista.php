<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Taxista extends Model
{
    protected $fillable = ['empresa_id', 'nombre', 'dni', 'placa', 'whatsapp', 'yape', 'token'];

    protected static function booted(): void
    {
        static::creating(function (Taxista $taxista) {
            if (empty($taxista->token)) {
                $taxista->token = Str::random(32);
            }
        });
    }

    public function empresa()
    {
        return $this->belongsTo(Empresa::class);
    }

    public function comisiones()
    {
        return $this->hasMany(Gasto::class)->where('categoria', 'comision_taxi');
    }

    public function reservas()
    {
        return $this->hasMany(ReservaTaxista::class);
    }
}