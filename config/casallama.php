<?php

/*
|--------------------------------------------------------------------------
| Sala de Eventos — el salón de eventos
|--------------------------------------------------------------------------
|
| Las tarifas son las de 2026, las mismas que publica la web y el PDF
| (/assets/docs/casa-llama-tarifas.pdf). Si cambian, se cambian aquí y la
| agenda del ERP cotiza solo.
|
*/

return [

    // La sala se alquila hasta la medianoche (desde el 10-11-2026; antes 22:00).
    // '24:00' es válido como hora de fin: MySQL TIME lo acepta y Carbon también.
    'horario' => [
        'apertura' => '08:00',
        'cierre'   => '24:00',
    ],

    // Mínimo de reserva. Ojo: NO es lo mismo que la hora gratis del huésped.
    'minimo_horas' => 2,

    /*
    | Tarifario de noviembre de 2026. La hora pasó a ser PLANA: antes había
    | banda de día (S/ 60) y banda de noche y fin de semana (S/ 80); ahora son
    | S/ 80 siempre, y el descuento se gana comprando coffee break, no por la
    | hora del día. Es lo que el dueño quiere empujar: sube el ticket y mejora
    | el margen frente a alquilar la sala pelada.
    */
    'tarifas' => [
        'hora'            => 80,
        // Con el coffee break Dulce y Salado para N personas o más.
        'hora_con_coffee' => 60,
        'coffee_minimo_pax' => 10,

        // Paquetes del tarifario de noviembre de 2026. Ya vienen rebajados:
        // el descuento del coffee break NO se les aplica encima (ver
        // CasaLlamaAgenda::cotizar, solo baja la modalidad 'hora').
        'medio_dia_horas'  => 4,
        'medio_dia_semana' => 260,
        'medio_dia_finde'  => 280,

        'dia_completo_horas' => 8,
        'dia_completo'       => 480,

        'bono_horas'  => 10,
        'bono_precio' => 550,
    ],

    // Por persona. 'activa_descuento' marca cuál baja la hora de sala.
    'coffee' => [
        'cafe_amazonico' => [
            'label'  => 'Café Amazónico',
            'desc'   => 'Café de la selva Fuego Amazónico e infusiones libres durante el taller',
            'precio' => 6,
            'activa_descuento' => false,
        ],
        'dulce_salado' => [
            'label'  => 'Dulce y Salado',
            'desc'   => 'Selección de bocaditos dulces y salados, con café, infusiones y agua',
            'precio' => 12,
            'activa_descuento' => true,
        ],
    ],

    /*
    | Bocaditos del paquete Dulce y Salado. REFERENCIA INTERNA: desde el
    | 13-11-2026 ni la web ni las respuestas automáticas los enumeran, porque
    | el servicio se reposicionó como coffee break empresarial y el detalle
    | «tipo fiesta» lo contradecía. Sirve para responder a mano si un cliente
    | pregunta exactamente qué se sirve.
    */
    'bocaditos' => [
        'salados' => ['empanaditas de carne, pollo o queso', 'enrolladitos de hot dog', 'cachitos'],
        'dulces'  => ['alfajores', 'piononos', 'pañuelitos', 'orejitas', 'niditos de amor'],
    ],

    'extras' => [
        // Tabla de chorizo regional con chifles, para 5 personas.
        'tabla_chorizo'        => 45,
        'tabla_chorizo_desde3' => 40,
        // Refresco natural libre durante el taller, POR PERSONA: chicha
        // morada, limonada o infusión fría de hierba luisa. El agua de mesa
        // va incluida sin costo y no se cobra nunca.
        'refresco_persona'     => 3,
        'hora_montaje'         => 30,
    ],

    // Huéspedes del hostal: 1 hora diaria sin costo, con reserva (bajó de 2 a 1
    // el 22-10-2026). Horario más amplio que el del público.
    'huesped' => [
        'horas_gratis_dia' => 1,
        'apertura'         => '07:00',
        'cierre'           => '23:00',
    ],

    /*
    |--------------------------------------------------------------------------
    | Beneficio del facilitador
    |--------------------------------------------------------------------------
    |
    | Quien dicta un taller gana horas de sala según cuántas habitaciones
    | ocupen sus alumnos. Nace de una idea del dueño («3 habitaciones, 3 horas»)
    | recalibrada: a 1 hora por habitación se regalaba entre el 75 % y el 100 %
    | del ingreso de la habitación que acababa de entrar, porque una estándar
    | cuesta S/ 80 y una hora de sala S/ 60-80.
    |
    | Por eso:
    |   - una hora por cada DOS habitaciones (se regala ~37 %, no ~75 %),
    |   - tope de 4 horas, que es el medio día que ya se vende,
    |   - solo en la banda barata (lun-jue y domingo, hasta las 18:00), que
    |     además son los días flojos de ocupación,
    |   - las horas ganadas SE SUMAN al mínimo pagado, nunca lo sustituyen:
    |     eso garantiza un suelo de ingreso en cada taller.
    |
    | Nace APAGADO a propósito. Primero hay que acumular dos o tres meses de
    | agenda para saber cuántas horas quedan ociosas de verdad; regalar horas
    | que ya se vendían sería perder dinero. Se enciende con
    | CASALLAMA_BENEFICIO_ACTIVO=true en el .env.
    |
    */
    'beneficio_facilitador' => [
        'activo'                => env('CASALLAMA_BENEFICIO_ACTIVO', false),
        'habitaciones_por_hora' => 2,
        'tope_horas'            => 4,
        // 0 = domingo … 6 = sábado (igual que Carbon::dayOfWeek).
        'dias'                  => [0, 1, 2, 3, 4],
        'hasta_hora'            => '18:00',
        // Horas que el facilitador paga sí o sí antes de empezar a descontar.
        'minimo_pagado'         => 2,
    ],

    // Qué se hace en la sala. 'celebracion' cubre cumpleaños, baby showers,
    // aniversarios; la columna `facilitador` guarda a quien reserva en todos
    // los casos.
    'tipos_evento' => [
        'taller'      => 'Taller',
        'celebracion' => 'Celebración',
        'reunion'     => 'Reunión / capacitación',
        'clase'       => 'Clase recurrente',
        'otro'        => 'Otro',
    ],

    'modalidades' => [
        'hora'         => 'Por hora',
        'medio_dia'    => 'Medio día (4 h)',
        'dia_completo' => 'Día completo (8 h)',
        'bono'         => 'Bono facilitador (10 h)',
        'huesped'      => 'Huésped del hostal',
        'cortesia'     => 'Cortesía',
    ],

    'estados' => [
        'solicitada' => 'Solicitada',
        'confirmada' => 'Confirmada',
        'realizada'  => 'Realizada',
        'cancelada'  => 'Cancelada',
    ],
];
