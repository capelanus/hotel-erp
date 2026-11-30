<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Reclamacion extends Model
{
    protected $table = 'reclamaciones';

    protected $fillable = [
        'correlativo', 'codigo_identificacion', 'token', 'presentado_en', 'origen', 'numero_hoja_fisica',
        'proveedor_razon_social', 'proveedor_ruc', 'proveedor_direccion',
        'consumidor_nombre', 'consumidor_doc_tipo', 'consumidor_doc_numero', 'consumidor_domicilio',
        'consumidor_email', 'consumidor_telefono', 'consumidor_medio_respuesta',
        'menor_de_edad', 'apoderado_nombre', 'apoderado_domicilio', 'apoderado_telefono', 'apoderado_email',
        'bien_tipo', 'bien_descripcion', 'bien_monto', 'reserva_codigo',
        'tipo', 'detalle', 'pedido', 'conformidad',
        'acciones', 'respuesta', 'respondido_en', 'vence_en',
        'ip', 'user_agent', 'copia_enviada_en',
    ];

    protected $casts = [
        'presentado_en'    => 'datetime',
        'respondido_en'    => 'datetime',
        'vence_en'         => 'datetime',
        'copia_enviada_en' => 'datetime',
        'menor_de_edad'    => 'boolean',
        'conformidad'      => 'boolean',
        'bien_monto'       => 'decimal:2',
    ];

    public function estaVencida(): bool
    {
        return !$this->respondido_en && $this->vence_en->isPast();
    }
}
