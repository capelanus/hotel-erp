<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory; // 👈 IMPORTANTE

class Habitacion extends Model
{
    use HasFactory; 

    protected $fillable = ['empresa_id', 'orden', 'numero', 'tipo', 'tipo_cama', 'ventana_calle', 'streaming', 'estado', 'precio_noche', 'precio_primera_noche', 'precio_taxi', 'comision_taxi', 'precio_taxi_segunda', 'precio_hora', 'precio_hora_noche', 'precio_late_checkout', 'observaciones'];
    protected $casts   = ['streaming' => 'array', 'ventana_calle' => 'boolean'];
    protected $table   = 'habitaciones';

    public function empresa()
    {
        return $this->belongsTo(Empresa::class);
    }

    public function estancias()
    {
        return $this->hasMany(Estancia::class); // 👈 la E debe ser mayúscula
    }
    public function estanciaActiva()
    {
        return $this->hasOne(Estancia::class)
            ->whereNotIn('estado', ['finalizada', 'cancelada']);
    }

    public function reportePendiente()
    {
        return $this->hasOne(ReporteLimpieza::class)
            ->whereIn('estado', ['pendiente', 'en_curso'])
            ->latest();
    }
}
