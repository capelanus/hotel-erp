<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Producto extends Model
{
    protected $fillable = ['empresa_id', 'nombre', 'precio', 'icono', 'foto', 'orden', 'activo', 'stock', 'stock_minimo'];

    protected $casts = ['activo' => 'boolean'];
}
