<?php

/*
 | Tarifas fijas de recepción. Los precios por habitación viven en la tabla
 | habitaciones; aquí van los importes que no dependen del cuarto.
 */
return [
    // Lo que vale la primera noche cuando un huésped por horas se queda a
    // dormir: lo pagado por horas se descuenta y se cobra solo la diferencia.
    'noche_completa' => (float) env('TARIFA_NOCHE_COMPLETA', 100),
];
