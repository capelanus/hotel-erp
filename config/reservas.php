<?php

return [
    // Horas después de la hora de llegada sin check-in para marcar no-show
    // (lo aplica el job nocturno reservas:no-show).
    'no_show_horas' => (int) env('RESERVAS_NO_SHOW_HORAS', 6),

    // Plazo por defecto para recibir el adelanto de una reserva solicitada.
    'adelanto_limite_horas' => (int) env('RESERVAS_ADELANTO_LIMITE_HORAS', 24),

    // Días que se conserva la identidad del huésped en una reserva, contados
    // desde el fin de la estancia (o la cancelación). Pasado el plazo,
    // reservas:purgar la anonimiza. ESTE NÚMERO ESTÁ PUBLICADO en
    // mihostal.example.com/privacidad/: si se cambia aquí, hay que cambiarlo
    // allí el mismo día, o la política promete algo que el sistema no hace.
    'purga_dias' => (int) env('RESERVAS_PURGA_DIAS', 365),

    // Rango razonable de fecha de llegada (relativo a hoy). Fuera de este
    // rango el formulario exige confirmación explícita.
    'llegada_min_dias' => -1,
    'llegada_max_dias' => 365,

    // Recargo por noche de una habitación con ventana a la calle. Se suma
    // al precio del tipo (ver TarifarioService::ventanaCalle): la 307 vale
    // 80 + 10 = 90 por noche, el mismo precio que cobra recepción.
    'recargo_ventana_calle' => (float) env('RESERVAS_RECARGO_VENTANA', 10),

    // Prefijo telefónico por defecto (Perú) para normalizar a E.164.
    'telefono_pais' => env('RESERVAS_TELEFONO_PAIS', '51'),

    'origenes' => [
        'whatsapp'           => 'WhatsApp',
        'instagram_facebook' => 'Instagram / Facebook',
        'llamada'            => 'Llamada',
        'web'                => 'Web',
        'booking'            => 'Booking',
        'taxi'               => 'Taxi',
        'walkin'             => 'Walk-in',
        'recomendado'        => 'Recomendado',
        'otro'               => 'Otro',
    ],

    'canales_seguimiento' => [
        'whatsapp' => 'WhatsApp',
        'llamada'  => 'Llamada',
        'email'    => 'Email',
        'otro'     => 'Otro',
        'sistema'  => 'Sistema',
    ],
];
