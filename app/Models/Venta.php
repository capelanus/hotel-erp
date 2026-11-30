<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Venta.php
class Venta extends Model {
    protected $fillable = ['empresa_id', 'usuario_id', 'cliente_id', 'habitacion_id', 'fecha', 'total', 'metodo_pago'];

    public function detalles() {
        return $this->hasMany(DetalleVenta::class);
    }

    public function cliente() {
        return $this->belongsTo(Cliente::class);
    }

    public function empresa() {
        return $this->belongsTo(Empresa::class);
    }

    public function habitacion() {
        return $this->belongsTo(Habitacion::class);
    }

    public function usuario() {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }
}
