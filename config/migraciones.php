<?php

return [

    /*
    |--------------------------------------------------------------------------
    | SLA de remisión a Migraciones
    |--------------------------------------------------------------------------
    | La norma (D.S. 011-2024-IN) no fija un plazo numérico expreso; este es
    | un umbral operativo interno. POR_VENCER se marca a la mitad del SLA.
    */
    'sla_horas' => env('MIGRACIONES_SLA_HORAS', 24),

    /*
    |--------------------------------------------------------------------------
    | Retención de evidencia (documento del huésped)
    |--------------------------------------------------------------------------
    | Días desde el checkout tras los cuales se purga el PDF del documento,
    | conservando los metadatos del registro. [decisión operativa: 5 años]
    */
    'retencion_dias' => env('MIGRACIONES_RETENCION_DIAS', 1825),

    /*
    |--------------------------------------------------------------------------
    | Límite de peso del documento (portal SIGRHE)
    |--------------------------------------------------------------------------
    */
    'documento_max_bytes' => 1024 * 1024, // 1 MB

    /*
    |--------------------------------------------------------------------------
    | Alerta diaria de vencidos
    |--------------------------------------------------------------------------
    | Número de WhatsApp del administrador. Requiere una integración de envío
    | saliente (no incluida aquí): el comando migraciones:alerta-diaria deja
    | la alerta registrada y lista para engancharse a esa integración cuando
    | exista (webhook / API de WhatsApp Business).
    */
    'alerta_whatsapp' => env('MIGRACIONES_ALERTA_WHATSAPP', '+51 999 999 999'),
    'alerta_webhook'  => env('MIGRACIONES_ALERTA_WEBHOOK'), // URL opcional a la que hacer POST

    /*
    |--------------------------------------------------------------------------
    | Catálogos verificados contra el portal
    |--------------------------------------------------------------------------
    | En false hasta que un administrador confirme manualmente que las
    | etiquetas de mig_tipo_documento/mig_nacionalidad coinciden carácter por
    | carácter con los <select> del portal SIGRHE (ver §3.1 de la spec).
    | El panel muestra un aviso mientras esto sea false.
    */
    'catalogos_verificados' => env('MIGRACIONES_CATALOGOS_VERIFICADOS', false),

];
