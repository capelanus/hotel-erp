<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SolicitudHuesped extends Model
{
    protected $table    = 'solicitudes_huesped';
    protected $fillable = ['empresa_id', 'estancia_id', 'habitacion_id', 'tipo', 'descripcion', 'estado', 'atendida_at'];
    protected $casts    = ['atendida_at' => 'datetime'];

    public function estancia()    { return $this->belongsTo(Estancia::class); }
    public function habitacion()  { return $this->belongsTo(Habitacion::class); }
    public function empresa()     { return $this->belongsTo(Empresa::class); }
}
