<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LlegadaTransporte extends Model
{
    use HasFactory;

    protected $table = 'llegadas_transporte';

    /** Las etiquetas son las que ve recepción; las claves no se tocan. */
    public const MEDIOS = [
        'uber'             => 'Uber',
        'cabify'           => 'Cabify',
        'indrive'          => 'InDrive',
        'taxi_aeropuerto'  => 'Taxi del aeropuerto (mostrador o vereda)',
        'taxi_calle'       => 'Taxi de la calle',
        'aerodirecto'      => 'AeroDirecto + Metropolitano',
        'traslado_nuestro' => 'Traslado nuestro',
        'otro'             => 'Otro',
    ];

    /** Medios que son un auto privado contratado: los comparables entre sí. */
    public const MEDIOS_AUTO = ['uber', 'cabify', 'indrive', 'taxi_aeropuerto', 'taxi_calle', 'traslado_nuestro'];

    protected $fillable = [
        'empresa_id', 'fecha', 'hora', 'medio', 'monto', 'moneda',
        'origen', 'destino', 'estancia_id', 'notas', 'created_by',
    ];

    protected $casts = [
        'fecha' => 'date',
        'monto' => 'decimal:2',
    ];

    public function estancia(): BelongsTo
    {
        return $this->belongsTo(Estancia::class);
    }

    public function medioLabel(): string
    {
        return self::MEDIOS[$this->medio] ?? $this->medio;
    }
}
