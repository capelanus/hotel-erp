<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MigAccesoLog extends Model
{
    protected $table = 'mig_acceso_log';
    const UPDATED_AT = null;

    protected $fillable = ['registro_id', 'usuario_id', 'accion', 'ip', 'user_agent'];

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class);
    }

    public function registro(): BelongsTo
    {
        return $this->belongsTo(MigRegistroHuesped::class, 'registro_id');
    }

    public static function registrar(string $registroId, string $accion): void
    {
        static::create([
            'registro_id' => $registroId,
            'usuario_id'  => auth()->id(),
            'accion'      => $accion,
            'ip'          => request()->ip(),
            'user_agent'  => substr((string) request()->userAgent(), 0, 500),
        ]);
    }
}
