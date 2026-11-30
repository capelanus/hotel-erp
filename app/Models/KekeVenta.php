<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KekeVenta extends Model
{
    protected $fillable = ['keke_id', 'empresa_id', 'tajadas'];

    public function keke(): BelongsTo
    {
        return $this->belongsTo(Keke::class);
    }
}
