<?php

/*
 | Calificación del turno del recepcionista (0–100, se muestra también en
 | estrellas de 0 a 5). Los pesos suman 100. Cambiar un número aquí cambia
 | la nota de los turnos que se cierren después, no la de los ya cerrados.
 */
return [
    'pesos' => [
        'tareas'      => 40,  // tareas del turno marcadas
        'puntualidad' => 20,  // hora a la que inició sesión frente a su horario
        'caja'        => 20,  // el efectivo contado cuadra con lo esperado
        'registros'   => 10,  // check-ins con documento, nombre y nacionalidad
        'cierre'      => 10,  // cerró el turno contando la caja
    ],

    // Minutos tarde → puntos. El primer tramo que cumple gana. Llegar antes vale 100.
    'puntualidad' => [
        5  => 100,
        10 => 80,
        15 => 60,
        30 => 30,
    ],

    // Diferencia de caja en soles (sobre o falta) → puntos.
    'caja' => [
        0  => 100,
        5  => 70,
        20 => 40,
    ],

    // Hora a la que empieza cada turno.
    'inicio' => ['manana' => 7, 'tarde' => 13, 'noche' => 19, 'dia' => 7],
];
