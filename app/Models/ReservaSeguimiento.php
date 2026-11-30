<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReservaSeguimiento extends Model
{
    protected $table = 'reserva_seguimientos';

    protected $fillable = ['reserva_id', 'usuario_id', 'canal', 'nota'];

    public function reserva()
    {
        return $this->belongsTo(Reserva::class);
    }

    public function usuario()
    {
        return $this->belongsTo(Usuario::class);
    }

    public function canalLabel(): string
    {
        return config('reservas.canales_seguimiento')[$this->canal] ?? ucfirst($this->canal);
    }
}
