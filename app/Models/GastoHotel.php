<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GastoHotel extends Model
{
    protected $table = 'gastos_hotel';

    protected $fillable = [
        'empresa_id',
        'nombre',
        'categoria',
        'monto',
        'metodo_pago',
        'notas',
    ];

    public static array $categorias = [
        'alquiler'      => 'Alquiler',
        'luz'           => 'Luz / Electricidad',
        'agua'          => 'Agua',
        'telefono'      => 'Teléfono / Internet',
        'suscripcion'   => 'Suscripciones',
        'personal'      => 'Personal',
        'mantenimiento' => 'Mantenimiento',
        'otro'          => 'Otro',
    ];

    public static array $categoriasColores = [
        'alquiler'      => ['bg' => '#FEF4CC', 'color' => '#7a5800', 'border' => '#D4AA6E'],
        'luz'           => ['bg' => '#FFF3CD', 'color' => '#856404', 'border' => '#ffc107'],
        'agua'          => ['bg' => '#d1ecf1', 'color' => '#0c5460', 'border' => '#bee5eb'],
        'telefono'      => ['bg' => '#d4edda', 'color' => '#155724', 'border' => '#c3e6cb'],
        'suscripcion'   => ['bg' => '#F4F0FA', 'color' => '#5B2D8A', 'border' => '#C8B8E8'],
        'personal'      => ['bg' => '#EEF2FF', 'color' => '#1a3d6e', 'border' => '#93B4D4'],
        'mantenimiento' => ['bg' => '#FFF8F8', 'color' => '#8c2240', 'border' => '#f0b3c7'],
        'otro'          => ['bg' => '#F5EFE6', 'color' => '#9B8C7A', 'border' => '#DDD0C0'],
    ];

    public function empresa()
    {
        return $this->belongsTo(Empresa::class);
    }
}
