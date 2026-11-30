<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LeadGrupo extends Model
{
    protected $table = 'leads_grupo';

    protected $fillable = [
        'cotizacion_id', 'nombre', 'organizacion', 'email', 'whatsapp',
        'tipo_grupo', 'comentarios', 'resumen', 'consentimiento', 'ip', 'atendido_en',
    ];

    protected $casts = [
        'consentimiento' => 'boolean',
        'atendido_en'    => 'datetime',
    ];
}
