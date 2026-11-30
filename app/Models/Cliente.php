<?php

// app/Models/Cliente.php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Casts\Attribute;
use App\Models\Estancia;

class Cliente extends Model
{
    // app/Models/Cliente.php

    protected $fillable = [
        'empresa_id',
        'nombre',
        'email',
        'telefono',
        'nacionalidad',
        'sexo',
        'tipo_documento',
        'numero_documento',
        'whatsapp'
    ];

    protected function nombre(): Attribute
    {
        return Attribute::make(
            set: fn (string $value) => mb_convert_case(mb_strtolower($value), MB_CASE_TITLE, 'UTF-8'),
        );
    }

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class);
    }

    public function estancias() {
        return $this->hasMany(Estancia::class);
    }
}