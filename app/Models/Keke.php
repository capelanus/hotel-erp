<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Keke extends Model
{
    protected $fillable = ['empresa_id', 'nombre', 'total_tajadas', 'precio_tajada', 'notas', 'estado'];

    public function ventas(): HasMany
    {
        return $this->hasMany(KekeVenta::class);
    }

    public function tajasVendidas(): int
    {
        return (int) $this->ventas()->sum('tajadas');
    }

    public function tajasRestantes(): int
    {
        return max(0, $this->total_tajadas - $this->tajasVendidas());
    }
}
