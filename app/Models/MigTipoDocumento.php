<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MigTipoDocumento extends Model
{
    protected $table = 'mig_tipo_documento';
    protected $primaryKey = 'codigo';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = ['codigo', 'nombre', 'aplica_a', 'regex', 'requiere_pais', 'activo'];

    protected $casts = [
        'requiere_pais' => 'boolean',
        'activo'        => 'boolean',
    ];
}
