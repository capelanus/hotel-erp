<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HorarioSemana extends Model
{
    protected $table = 'horario_semana';

    protected $fillable = ['empresa_id', 'semana_inicio', 'dia', 'turno', 'usuario_id'];

    public function usuario()
    {
        return $this->belongsTo(Usuario::class);
    }

    public static array $diasNombres = [
        0 => 'Lunes', 1 => 'Martes', 2 => 'Miércoles',
        3 => 'Jueves', 4 => 'Viernes', 5 => 'Sábado', 6 => 'Domingo',
    ];

    // Recepción: turnos y días en que aplican
    public static array $turnosRecepcion = [
        'manana' => ['label' => 'Mañana', 'hora' => '07:00 – 13:00', 'dias' => [0, 1, 2, 3, 4, 5]],
        'tarde'  => ['label' => 'Tarde',  'hora' => '13:00 – 19:00', 'dias' => [0, 1, 2, 3, 4, 5]],
        'noche'  => ['label' => 'Noche',  'hora' => '19:00 – 07:00', 'dias' => [0, 1, 2, 3, 4, 5, 6]],
        'dia'    => ['label' => 'Día',    'hora' => '07:00 – 19:00', 'dias' => [6]],
    ];

    // Limpieza: horario varía en domingo
    public static array $horasLimpieza = [
        0 => '12:00 – 22:00',
        1 => '12:00 – 22:00',
        2 => '12:00 – 22:00',
        3 => '12:00 – 22:00',
        4 => '12:00 – 22:00',
        5 => '12:00 – 22:00',
        6 => '12:00 – 20:00',
    ];
}
