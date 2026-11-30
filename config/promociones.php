<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Promoción: descuento en la primera noche (reserva web)
    |--------------------------------------------------------------------------
    | Aplica solo a tipos de habitación con recargo de primera noche
    | (precio_primera_noche en la tabla habitaciones) — hoy, "estandar".
    | El descuento nunca baja el precio de la primera noche por debajo del
    | precio normal por noche (ver TarifarioService::inventario()).
    |
    | Para apagar la promo sin tocar código: PROMO_PRIMERA_NOCHE_ACTIVO=false
    | en el .env del servidor.
    */
    // APAGADA desde el 2026-10-06: el canal web cobra tarifa plana desde la
    // primera noche (TarifarioService::inventarioPublico), asi que esta promo
    // ya no interviene en ningun precio publico. Se conserva el cableado por
    // si alguna vez se quiere una promo en caminos internos.
    'primera_noche' => [
        'activo' => env('PROMO_PRIMERA_NOCHE_ACTIVO', false),
        'monto'  => (float) env('PROMO_PRIMERA_NOCHE_MONTO', 20),
    ],

];
