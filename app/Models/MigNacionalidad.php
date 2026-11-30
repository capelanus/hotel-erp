<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MigNacionalidad extends Model
{
    protected $table = 'mig_nacionalidad';
    protected $primaryKey = 'iso3';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = ['iso3', 'nombre_es', 'etiqueta_portal', 'activo'];

    protected $casts = [
        'activo' => 'boolean',
    ];
}
