<?php

use App\Http\Controllers\Api\ReservaApiController;
use Illuminate\Support\Facades\Route;

/*
 * API para las automatizaciones de n8n. Todo pide un token de Sanctum
 * (Authorization: Bearer ...) que se crea y revoca en /ajustes.
 *
 * OJO: las rutas públicas /api/web/* (tarifario, disponibilidad, leads de
 * grupo) viven en routes/web.php y no llevan token: son para el sitio de
 * marketing. No mezclar ambas cosas.
 */
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/reservas/seguimiento', [ReservaApiController::class, 'seguimiento'])->name('api.reservas.seguimiento');
    Route::get('/reservas/{reserva}', [ReservaApiController::class, 'show'])->name('api.reservas.show');
    Route::post('/reservas/{reserva}/bitacora', [ReservaApiController::class, 'bitacora'])->name('api.reservas.bitacora');
});
