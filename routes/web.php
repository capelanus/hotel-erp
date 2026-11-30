<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\ClienteController;
use App\Http\Controllers\HabitacionController;
use App\Http\Controllers\VentaController;
use App\Http\Controllers\UsuarioController;
use App\Http\Controllers\DisponibilidadController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EstanciaController;
use App\Http\Controllers\ProductoController;
use App\Http\Controllers\TurnoController;
use App\Http\Controllers\GastoController;
use App\Http\Controllers\HistorialController;
use App\Http\Controllers\HorarioController;
use App\Http\Controllers\NotificacionController;
use App\Http\Controllers\ReservaController;
use App\Http\Controllers\ReparacionController;
use App\Http\Controllers\KioscoController;
use App\Http\Controllers\MensajeController;
use App\Http\Controllers\InventarioController;
use App\Http\Controllers\TaxistaController;
use App\Http\Controllers\TaxistaPortalController;
use App\Http\Controllers\HuespedPortalController;
use App\Http\Controllers\GastoHotelController;
use App\Http\Controllers\HoyController;
use App\Http\Controllers\KekeController;
use App\Http\Controllers\DesayunoController;
use App\Http\Controllers\IngresoCajaController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\LibroReclamacionesController;
use App\Http\Controllers\CasaLlamaController;
use App\Http\Controllers\LlegadaTransporteController;
use App\Http\Controllers\MigracionController;

Route::get('/', function () {
    return redirect('/dashboard');
});

// Motor de reservas público — sin autenticación
Route::get('/reservar',                        [BookingController::class, 'index'])->name('booking.index');
Route::post('/reservar/disponibilidad',        [BookingController::class, 'disponibilidad'])->name('booking.disponibilidad');
Route::post('/reservar',                       [BookingController::class, 'store'])->name('booking.store');
Route::post('/reservar/codigo',                [BookingController::class, 'validarCodigo'])
    ->middleware('throttle:10,1')->name('booking.codigo');
Route::get('/reservar/confirmacion/{token}',   [BookingController::class, 'confirmacion'])->name('booking.confirmacion');

/* ── Libro de Reclamaciones virtual ──────────────────────────────────
   Publico y sin auth: el art. 151 de la Ley 29571 (mod. Ley 32495) exige
   que el enlace sea visible y facilmente accesible. La hoja se sirve por
   un token de 64 hex y con throttle: NO repetir el patron de 8 caracteres
   sin limite de /reservar/confirmacion/{token}. */
Route::get('/libro-de-reclamaciones',  [LibroReclamacionesController::class, 'create'])
    ->middleware('throttle:30,1')->name('reclamaciones.create');
Route::post('/libro-de-reclamaciones', [LibroReclamacionesController::class, 'store'])
    ->middleware('throttle:5,1')->name('reclamaciones.store');
Route::get('/libro-de-reclamaciones/hoja/{token}', [LibroReclamacionesController::class, 'hoja'])
    ->middleware('throttle:20,1')->whereAlphaNumeric('token')->name('reclamaciones.hoja');

// Tarifario publico para la web de marketing (mihostal.example.com) — sin autenticacion
Route::get('/api/web/tarifario', [BookingController::class, 'apiTarifario'])->name('api.web.tarifario');
Route::get('/api/web/disponibilidad', [BookingController::class, 'apiDisponibilidad'])
    ->middleware('throttle:60,1')->name('api.web.disponibilidad');
Route::post('/api/web/lead-grupo', [BookingController::class, 'apiLeadGrupo'])
    ->middleware('throttle:6,1')->name('api.web.lead_grupo');

// Calendario iCal para pegar en el extranet de Booking.com (público, con token)
Route::get('/ical/{tipo}/{token}.ics', \App\Http\Controllers\IcalExportController::class)
    ->middleware('throttle:60,1')->whereAlphaNumeric('token')->name('ical.export');

// Kiosco — público, sin autenticación
Route::get('/kiosco', [KioscoController::class, 'index'])->name('kiosco.index');

// Kiosco precios — solo con auth (recepcionista ajusta precios desde su terminal)
Route::get('/kiosco/precios', [KioscoController::class, 'precios'])->middleware('auth')->name('kiosco.precios');
Route::post('/kiosco/precios', [KioscoController::class, 'guardarPrecios'])->middleware('auth')->name('kiosco.guardarPrecios');
Route::post('/kiosco/tipo', [KioscoController::class, 'setTipo'])->middleware('auth')->name('kiosco.setTipo');
// Endpoint público para polling rápido del kiosco
Route::get('/kiosco/estado', [KioscoController::class, 'estado'])->name('kiosco.estado');

Route::get('/checkout', [App\Http\Controllers\HabitacionController::class, 'checkout'])
    ->middleware('auth')->name('habitaciones.checkout');



use App\Models\Estancia;

Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth'])->name('dashboard');

// Panel gerencial (solo admin) — números del negocio
Route::get('/panel', [\App\Http\Controllers\PanelController::class, 'index'])
    ->middleware(['auth', 'solo_admin'])->name('panel.index');

Route::get('/web', [\App\Http\Controllers\WebController::class, 'index'])
    ->middleware(['auth', 'solo_admin'])->name('web.index');

Route::post('/web/tipos/{tipo}/toggle', [\App\Http\Controllers\WebController::class, 'toggleTipo'])
    ->middleware(['auth', 'solo_admin'])->name('web.tipos.toggle');

// Códigos de descuento de un solo uso para reservas web (solo admin)
Route::middleware(['auth', 'solo_admin'])->group(function () {
    Route::get('/codigos-descuento', [App\Http\Controllers\CodigoDescuentoController::class, 'index'])->name('codigos-descuento.index');
    Route::post('/codigos-descuento', [App\Http\Controllers\CodigoDescuentoController::class, 'store'])->name('codigos-descuento.store');
    Route::post('/codigos-descuento/{codigo}/anular', [App\Http\Controllers\CodigoDescuentoController::class, 'anular'])->name('codigos-descuento.anular');
});

Route::post('/web/ical/{tipo}', [\App\Http\Controllers\WebController::class, 'guardarIcal'])
    ->middleware(['auth', 'solo_admin'])->name('web.ical.guardar');
Route::post('/web/ical/{tipo}/sincronizar', [\App\Http\Controllers\WebController::class, 'sincronizarIcal'])
    ->middleware(['auth', 'solo_admin'])->name('web.ical.sincronizar');
Route::post('/web/ical-token', [\App\Http\Controllers\WebController::class, 'regenerarTokenIcal'])
    ->middleware(['auth', 'solo_admin'])->name('web.ical.token');

// Cómo llegó cada huésped desde el aeropuerto y qué pagó. Alimenta los rangos
// reales que /aeropuerto/ promete publicar en vez de inventar tarifas.
Route::middleware('auth')->prefix('llegadas')->name('llegadas.')->group(function () {
    Route::get('/',            [LlegadaTransporteController::class, 'index'])->name('index');
    Route::post('/',           [LlegadaTransporteController::class, 'store'])->name('store');
    Route::delete('/{llegada}', [LlegadaTransporteController::class, 'destroy'])->name('destroy');
});

// Sala de Eventos — agenda del salón de eventos.
// Solo personal del hostal: la sala no se reserva desde la web, el cliente
// escribe por WhatsApp y recepción la agenda aquí.
Route::middleware('auth')->prefix('casa-llama')->name('casallama.')->group(function () {
    // La agenda la ve todo el hostal (recepción solo los días con evento).
    Route::get('/', [CasaLlamaController::class, 'index'])->name('index');

    // Todo lo demás es de la administración del salón: dinero y contactos.
    Route::middleware('admin_casallama')->group(function () {
        Route::get('/nueva',                 [CasaLlamaController::class, 'create'])->name('create');
        Route::post('/',                     [CasaLlamaController::class, 'store'])->name('store');
        Route::get('/cotizar',               [CasaLlamaController::class, 'cotizar'])->name('cotizar');
        Route::get('/cotizacion',            [CasaLlamaController::class, 'cotizacion'])->name('cotizacion');
        Route::get('/cobros',                [CasaLlamaController::class, 'cobros'])->name('cobros');
        Route::get('/reportes',              [CasaLlamaController::class, 'reportes'])->name('reportes');
        Route::get('/respuestas',            [CasaLlamaController::class, 'respuestas'])->name('respuestas');
        Route::post('/respuestas/{clave}',   [CasaLlamaController::class, 'guardarRespuesta'])->name('respuestas.guardar');
        Route::get('/{casallama}/editar',    [CasaLlamaController::class, 'edit'])->name('edit');
        Route::get('/{casallama}/contrato',  [CasaLlamaController::class, 'contrato'])->name('contrato');
        Route::put('/{casallama}',           [CasaLlamaController::class, 'update'])->name('update');
        Route::post('/{casallama}/cancelar', [CasaLlamaController::class, 'cancelar'])->name('cancelar');
        Route::post('/{casallama}/pagos',    [CasaLlamaController::class, 'registrarPago'])->name('pagos.store');
        Route::post('/{casallama}/pagos/{pago}/anular', [CasaLlamaController::class, 'anularPago'])->name('pagos.anular');
    });
});

// Migraciones — Registro de Huéspedes Extranjeros (D.S. 011-2024-IN)
// El panel y el envío son accesibles a todos los roles de recepción (con
// datos acotados a lo suyo para recepcionista); el reporte legal MINCETUR y
// anular quedan solo para admin/empleado.
Route::middleware('auth')->prefix('migraciones')->name('migraciones.')->group(function () {
    Route::get('/', [MigracionController::class, 'panel'])->name('panel');
    Route::get('/{registro}/enviar', [MigracionController::class, 'enviarForm'])->name('enviar');
    Route::post('/{registro}/marcar-enviado', [MigracionController::class, 'marcarEnviado'])->name('marcarEnviado');
    Route::post('/{registro}/completar', [MigracionController::class, 'completar'])->name('completar');
    Route::get('/{registro}/documento', [MigracionController::class, 'documento'])->name('documento');

    Route::middleware('solo_admin')->group(function () {
        Route::post('/{registro}/anular', [MigracionController::class, 'anular'])->name('anular');
        Route::get('/reporte/mincetur', [MigracionController::class, 'reporteMincetur'])->name('mincetur');
    });
});

Route::get('/hoy', [HoyController::class, 'index'])
    ->middleware('auth')->name('hoy.index');

Route::get('/resenas', [\App\Http\Controllers\ResenaController::class, 'index'])
    ->middleware('auth')->name('resenas.index');
Route::post('/resenas/{estancia}/enviada', [\App\Http\Controllers\ResenaController::class, 'marcarEnviada'])
    ->middleware('auth')->name('resenas.marcarEnviada');

Route::get('/desayunos', [DesayunoController::class, 'index'])
    ->middleware('auth')->name('desayunos.index');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::post('/estancias/{estancia}/checkout', [EstanciaController::class, 'checkout'])
    ->middleware(['auth'])
    ->name('estancias.checkout');


Route::get('/clientes/buscar-dni', [ClienteController::class, 'buscarDni'])->middleware('auth')->name('clientes.buscarDni');
Route::get('/clientes/registro', [ClienteController::class, 'registro'])->middleware('auth')->name('clientes.registro');
Route::get('/clientes/ficha-diaria', [ClienteController::class, 'fichaDiaria'])->middleware('auth')->name('clientes.fichaDiaria');
Route::get('/clientes/{cliente}/historial', [ClienteController::class, 'historialCliente'])->middleware('auth')->name('clientes.historial');
Route::resource('clientes', ClienteController::class)->middleware('auth');
Route::post('/habitaciones/reordenar', [HabitacionController::class, 'reordenar'])
    ->middleware(['auth','solo_admin'])->name('habitaciones.reordenar');
Route::post('/habitaciones/{habitacion}/duplicar', [HabitacionController::class, 'duplicar'])
    ->middleware(['auth','solo_admin'])->name('habitaciones.duplicar');
Route::resource('habitaciones', HabitacionController::class)
    ->middleware('auth')
    ->only(['index','show']);
Route::resource('habitaciones', HabitacionController::class)
    ->middleware(['auth','solo_admin'])
    ->only(['create','store','edit','update','destroy']);
Route::resource('estancias', EstanciaController::class)->middleware('auth');;
Route::resource('ventas', VentaController::class)->only(['index','store'])->middleware('auth');

// Historial — visible para todos, solo lectura
Route::get('/historial', [HistorialController::class, 'index'])->middleware(['auth'])->name('historial.index');
// Historial de una habitación entre fechas (sin habitación: abre la primera)
Route::get('/historial-habitacion/{habitacion?}', [\App\Http\Controllers\HistorialHabitacionController::class, 'show'])
    ->middleware(['auth'])->name('habitaciones.historial');

// Horario semanal — lectura para todos, guardar solo admin
Route::get('/horario', [HorarioController::class, 'index'])->middleware(['auth'])->name('horario.index');
Route::post('/horario', [HorarioController::class, 'guardar'])->middleware(['auth'])->name('horario.guardar');

// Solo admin/empleado
Route::resource('productos', ProductoController::class)->except(['show','create'])->middleware(['auth','solo_admin']);

Route::middleware('auth')->group(function () {
    Route::get('/kekes', [KekeController::class, 'index'])->name('kekes.index');
    Route::post('/kekes', [KekeController::class, 'store'])->name('kekes.store');
    Route::post('/kekes/{keke}/vender', [KekeController::class, 'vender'])->name('kekes.vender');
    Route::post('/kekes/{keke}/cerrar', [KekeController::class, 'cerrar'])->name('kekes.cerrar');
});
Route::post('/usuarios/{usuario}/duplicar', [UsuarioController::class, 'duplicar'])
    ->middleware(['auth','solo_admin'])->name('usuarios.duplicar');
Route::post('/usuarios/{usuario}/password', [UsuarioController::class, 'cambiarPassword'])
    ->middleware(['auth','solo_admin'])->name('usuarios.password');
Route::resource('usuarios', UsuarioController::class)->middleware(['auth','solo_admin']);

// Gastos del Hotel (solo admin)
Route::get('gastos-hotel', [GastoHotelController::class, 'index'])->middleware(['auth','solo_admin'])->name('gastos-hotel.index');
Route::post('gastos-hotel', [GastoHotelController::class, 'store'])->middleware(['auth','solo_admin'])->name('gastos-hotel.store');
Route::put('gastos-hotel/{gastoHotel}', [GastoHotelController::class, 'update'])->middleware(['auth','solo_admin'])->name('gastos-hotel.update');
Route::delete('gastos-hotel/{gastoHotel}', [GastoHotelController::class, 'destroy'])->middleware(['auth','solo_admin'])->name('gastos-hotel.destroy');

// Reparaciones (todos los roles)
Route::get('/reparaciones/imprimir', [ReparacionController::class, 'imprimir'])
    ->middleware('auth')->name('reparaciones.imprimir');
Route::get('/reparaciones', [ReparacionController::class, 'index'])
    ->middleware('auth')->name('reparaciones.index');
Route::post('/reparaciones', [ReparacionController::class, 'store'])
    ->middleware('auth')->name('reparaciones.store');
Route::patch('/reparaciones/{reparacion}/resolver', [ReparacionController::class, 'resolver'])
    ->middleware('auth')->name('reparaciones.resolver');
Route::patch('/reparaciones/{reparacion}/reabrir', [ReparacionController::class, 'reabrir'])
    ->middleware('auth')->name('reparaciones.reabrir');
Route::delete('/reparaciones/{reparacion}', [ReparacionController::class, 'destroy'])
    ->middleware('auth')->name('reparaciones.destroy');

// Pagos de una estancia (añadir, eliminar)
Route::post('/estancias/{estancia}/tiempo-adicional', [EstanciaController::class, 'tiempoAdicional'])
    ->middleware('auth')->name('estancias.tiempoAdicional');
Route::post('/estancias/{estancia}/anadir-horas', [EstanciaController::class, 'anadirHoras'])
    ->middleware('auth')->name('estancias.anadirHoras');
Route::post('/estancias/{estancia}/noche-completa', [EstanciaController::class, 'nocheCompleta'])
    ->middleware('auth')->name('estancias.nocheCompleta');
Route::post('/estancias/{estancia}/observaciones', [EstanciaController::class, 'observaciones'])
    ->middleware('auth')->name('estancias.observaciones');
Route::post('/estancias/{estancia}/cobrar-deuda', [EstanciaController::class, 'cobrarDeuda'])
    ->middleware('auth')->name('estancias.cobrarDeuda');
Route::get('/estancias/{estancia}/detalle', [EstanciaController::class, 'detalle'])
    ->middleware('auth')->name('estancias.detalle');

Route::post('/estancias/{estancia}/pagos', [EstanciaController::class, 'agregarPago'])
    ->middleware('auth')->name('estancias.pagos.store');
Route::delete('/estancias/{estancia}/pagos/{pago}', [EstanciaController::class, 'eliminarPago'])
    ->middleware('auth')->name('estancias.pagos.destroy');
Route::patch('/estancias/{estancia}/pagos/{pago}', [EstanciaController::class, 'corregirPago'])
    ->middleware('auth')->name('estancias.pagos.update');

// Mi turno y gastos (todos los roles excepto limpieza)
Route::get('/mi-turno', [TurnoController::class, 'miTurno'])->middleware('auth')->name('turno.mi');
Route::post('/mi-turno/cerrar', [TurnoController::class, 'cerrarTurno'])->middleware('auth')->name('turno.cerrar');
Route::post('/turno/iniciar', [TurnoController::class, 'iniciarTurno'])->middleware('auth')->name('turno.iniciar');
Route::post('/turno/terminar', [TurnoController::class, 'terminarTurno'])->middleware('auth')->name('turno.terminar');
Route::get('/mi-turno/reporte/{turno}', [TurnoController::class, 'reporte'])->middleware('auth')->name('turno.reporte');
Route::get('/resumen-dia/{fecha}', [TurnoController::class, 'resumenDiaPorFecha'])->middleware('auth')->name('turno.resumenDia');
Route::get('/gastos', [GastoController::class, 'index'])->middleware('auth')->name('gastos.index');
Route::post('/gastos', [GastoController::class, 'store'])->middleware('auth')->name('gastos.store');
Route::post('/gastos/entrega-efectivo', [GastoController::class, 'entregar'])->middleware('auth')->name('gastos.entrega');
Route::delete('/gastos/{gasto}', [GastoController::class, 'destroy'])->middleware('auth')->name('gastos.destroy');
Route::post('/ingresos-caja', [IngresoCajaController::class, 'store'])->middleware('auth')->name('ingresos-caja.store');
Route::delete('/ingresos-caja/{ingresoCaja}', [IngresoCajaController::class, 'destroy'])->middleware('auth')->name('ingresos-caja.destroy');

// Taxistas — panel privado
Route::middleware('auth')->group(function () {
    Route::get('/taxistas', [TaxistaController::class, 'index'])->name('taxistas.index');
    Route::post('/taxistas', [TaxistaController::class, 'store'])->name('taxistas.store');
    Route::put('/taxistas/{taxista}', [TaxistaController::class, 'update'])->name('taxistas.update');
    Route::delete('/taxistas/{taxista}', [TaxistaController::class, 'destroy'])->name('taxistas.destroy');
    Route::get('/taxistas/{taxista}/comisiones', [TaxistaController::class, 'comisiones'])->name('taxistas.comisiones');
});

// Taxistas — registro público vía QR (sin auth)
Route::get('/taxista/registro/{empresa}', [TaxistaController::class, 'registroPublico'])->name('taxistas.registroPublico');
Route::post('/taxista/registro/{empresa}', [TaxistaController::class, 'guardarRegistroPublico'])->name('taxistas.guardarRegistroPublico');

// Taxistas — portal personal (sin auth, acceso por token)
Route::get('/taxista/portal/{token}', [TaxistaPortalController::class, 'portal'])->name('taxistas.portal');
Route::post('/taxista/portal/{token}/reservar', [TaxistaPortalController::class, 'reservar'])->name('taxistas.reservar');

// Taxistas — gestión admin de solicitudes (con auth)
Route::middleware('auth')->group(function () {
    Route::get('/taxistas/solicitudes', [TaxistaPortalController::class, 'solicitudes'])->name('taxistas.solicitudes');
    Route::post('/taxistas/solicitudes/{reservaTaxista}/confirmar', [TaxistaPortalController::class, 'confirmar'])->name('taxistas.solicitudes.confirmar');
    Route::post('/taxistas/solicitudes/{reservaTaxista}/cancelar', [TaxistaPortalController::class, 'cancelar'])->name('taxistas.solicitudes.cancelar');
});
// Disponibilidad de habitaciones
Route::get('/cambio-habitacion', [EstanciaController::class, 'cambioHabitacion'])
    ->middleware('auth')->name('estancias.cambioHabitacion');

Route::post('/cambio-habitacion/{estancia}', [EstanciaController::class, 'aplicarCambio'])
    ->middleware('auth')->name('estancias.aplicarCambio');

// Calendario de disponibilidad por tipo (estilo extranet de Booking)
Route::get('/calendario', [\App\Http\Controllers\CalendarioController::class, 'index'])
    ->middleware('auth')->name('calendario.index');

// Precios por día (temporadas). Editar: solo administración, lo controla el
// propio controlador para responder 403 en vez de redirigir (son llamadas JSON).
Route::post('/tarifas/dia', [\App\Http\Controllers\TarifaDiaController::class, 'dia'])
    ->middleware('auth')->name('tarifas.dia');
Route::post('/tarifas/bloque', [\App\Http\Controllers\TarifaDiaController::class, 'bloque'])
    ->middleware('auth')->name('tarifas.bloque');
Route::get('/tarifas/cotizar', [\App\Http\Controllers\TarifaDiaController::class, 'cotizar'])
    ->middleware('auth')->name('tarifas.cotizar');

// Antes del resource: /reservas/coincidencias no debe caer en reservas.show
Route::get('/reservas/coincidencias', [ReservaController::class, 'coincidencias'])->middleware('auth')->name('reservas.coincidencias');
// Busca la reserva por el código que el huésped dicta al llegar.
Route::get('/reservas/por-codigo', [ReservaController::class, 'porCodigo'])->middleware('auth')->name('reservas.porCodigo');
Route::resource('reservas', ReservaController::class)->only(['index','create','store','show','update'])->middleware('auth');
Route::get('/reservas/{reserva}/voucher', [ReservaController::class, 'voucher'])->middleware('auth')->name('reservas.voucher');
Route::delete('/reservas/{reserva}/cancelar', [ReservaController::class, 'cancelar'])->middleware('auth')->name('reservas.cancelar');
Route::post('/reservas/{reserva}/checkin', [ReservaController::class, 'convertirCheckin'])->middleware('auth')->name('reservas.convertirCheckin');
Route::post('/reservas/{reserva}/abonos', [ReservaController::class, 'agregarAbono'])->middleware('auth')->name('reservas.agregarAbono');
Route::post('/reservas/{reserva}/contactado', [ReservaController::class, 'contactado'])->middleware('auth')->name('reservas.contactado');
Route::post('/reservas/{reserva}/seguimientos', [ReservaController::class, 'seguimiento'])->middleware('auth')->name('reservas.seguimientos.store');
Route::post('/reservas/{reserva}/no-show', [ReservaController::class, 'noShow'])->middleware('auth')->name('reservas.noShow');
Route::post('/reservas/{reserva}/reprogramar', [ReservaController::class, 'reprogramar'])->middleware('auth')->name('reservas.reprogramar');
Route::post('/reservas/{reserva}/habitacion', [ReservaController::class, 'asignarHabitacion'])->middleware('auth')->name('reservas.asignarHabitacion');
Route::post('/reservas/{reserva}/whatsapp/{plantilla}', [ReservaController::class, 'whatsapp'])
    ->middleware('auth')
    ->whereIn('plantilla', ['confirmacion', 'adelanto', 'recordatorio', 'sigue_en_pie'])
    ->name('reservas.whatsapp');

/* Noches guardadas: estadías que el hotel le debe a huéspedes que pagaron y no
   durmieron. La búsqueda va antes del parámetro {noche} para que /buscar no se
   confunda con un id. */
Route::get('/noches-guardadas/buscar', [\App\Http\Controllers\NocheGuardadaController::class, 'buscar'])
    ->middleware('auth')->name('noches-guardadas.buscar');
Route::get('/noches-guardadas', [\App\Http\Controllers\NocheGuardadaController::class, 'index'])
    ->middleware('auth')->name('noches-guardadas.index');
Route::post('/noches-guardadas', [\App\Http\Controllers\NocheGuardadaController::class, 'store'])
    ->middleware('auth')->name('noches-guardadas.store');
Route::post('/noches-guardadas/{noche}/usar', [\App\Http\Controllers\NocheGuardadaController::class, 'usar'])
    ->middleware('auth')->name('noches-guardadas.usar');
Route::post('/noches-guardadas/{noche}/anular', [\App\Http\Controllers\NocheGuardadaController::class, 'anular'])
    ->middleware('auth')->name('noches-guardadas.anular');

// Ajustes del hotel (datos de cobro para las plantillas, ventanas de tiempo)
Route::get('/ajustes', [\App\Http\Controllers\AjusteController::class, 'index'])
    ->middleware(['auth', 'solo_admin'])->name('ajustes.index');
Route::post('/ajustes', [\App\Http\Controllers\AjusteController::class, 'update'])
    ->middleware(['auth', 'solo_admin'])->name('ajustes.update');
Route::post('/ajustes/webhook/secreto', [\App\Http\Controllers\AjusteController::class, 'regenerarSecretoWebhook'])
    ->middleware(['auth', 'solo_admin'])->name('ajustes.webhook.secreto');
Route::post('/ajustes/webhook/probar', [\App\Http\Controllers\AjusteController::class, 'probarWebhook'])
    ->middleware(['auth', 'solo_admin'])->name('ajustes.webhook.probar');
Route::post('/ajustes/whatsapp', [\App\Http\Controllers\AjusteController::class, 'guardarWhatsapp'])
    ->middleware(['auth', 'solo_admin'])->name('ajustes.whatsapp.update');
Route::post('/ajustes/whatsapp/probar', [\App\Http\Controllers\AjusteController::class, 'probarWhatsapp'])
    ->middleware(['auth', 'solo_admin'])->name('ajustes.whatsapp.probar');
Route::post('/ajustes/tokens', [\App\Http\Controllers\AjusteController::class, 'crearToken'])
    ->middleware(['auth', 'solo_admin'])->name('ajustes.tokens.store');
Route::delete('/ajustes/tokens/{token}', [\App\Http\Controllers\AjusteController::class, 'revocarToken'])
    ->middleware(['auth', 'solo_admin'])->name('ajustes.tokens.destroy');

Route::get('/renovaciones', [EstanciaController::class, 'renovaciones'])
    ->middleware('auth')->name('estancias.renovaciones');

Route::match(['get','post'], '/reporte/checkins/acceso', [EstanciaController::class, 'checkinsAcceso'])
    ->middleware('auth')->name('estancias.checkinsAcceso');
Route::get('/reporte/checkins', [EstanciaController::class, 'reporteCheckins'])
    ->middleware('auth')->name('estancias.reporteCheckins');

Route::get('/reporte/checkins/{fecha}', [EstanciaController::class, 'detalleCheckinsDia'])
    ->where('fecha', '\d{4}-\d{2}-\d{2}')
    ->middleware('auth')->name('estancias.detalleCheckinsDia');

Route::post('/renovaciones/{estancia}', [EstanciaController::class, 'renovar'])
    ->middleware('auth')->name('estancias.renovar');
Route::post('/renovaciones-historial/{historial}/editar', [EstanciaController::class, 'editarRenovacion'])
    ->middleware('auth')->name('renovaciones.editar');
Route::delete('/renovaciones-historial/{historial}', [EstanciaController::class, 'eliminarRenovacion'])
    ->middleware('auth')->name('renovaciones.eliminar');

Route::get('/mantenimiento', [HabitacionController::class, 'mantenimiento'])
    ->middleware('auth')->name('habitaciones.mantenimiento');

Route::get('/limpieza/hoy', [HabitacionController::class, 'limpiezaHoy'])
    ->middleware('auth')->name('limpieza.hoy');
Route::get('/limpieza/ocupacion', [HabitacionController::class, 'ocupacionLimpieza'])
    ->middleware('auth')->name('limpieza.ocupacion');

Route::post('/mantenimiento/{habitacion}/observacion', [HabitacionController::class, 'guardarObservacion'])
    ->middleware('auth')->name('habitaciones.guardarObservacion');

Route::post('/mantenimiento/{habitacion}/disponible', [HabitacionController::class, 'marcarDisponible'])
    ->middleware('auth')->name('habitaciones.marcarDisponible');

Route::post('/mantenimiento/{habitacion}/revertir-checkout', [HabitacionController::class, 'revertirCheckout'])
    ->middleware('auth')->name('habitaciones.revertirCheckout');

Route::post('/mantenimiento/{habitacion}/completar', [HabitacionController::class, 'completarLimpieza'])
    ->middleware('auth')->name('habitaciones.completarLimpieza');

// Mensajes del equipo
Route::get('/mensajes', [MensajeController::class, 'index'])->middleware('auth')->name('mensajes.index');
Route::post('/mensajes', [MensajeController::class, 'store'])->middleware('auth')->name('mensajes.store');
Route::get('/mensajes/nuevos', [MensajeController::class, 'nuevos'])->middleware('auth')->name('mensajes.nuevos');
Route::delete('/mensajes/{mensaje}', [MensajeController::class, 'destroy'])->middleware('auth')->name('mensajes.destroy');

// Inventario de tienda
Route::get('/inventario', [InventarioController::class, 'index'])->middleware('auth')->name('inventario.index');
Route::post('/inventario/ajustar/{producto}', [InventarioController::class, 'ajustar'])->middleware('auth')->name('inventario.ajustar');
Route::post('/inventario/minimo/{producto}', [InventarioController::class, 'actualizarMinimo'])->middleware('auth')->name('inventario.minimo');

Route::post('/mantenimiento/{habitacion}/iniciar', [HabitacionController::class, 'iniciarLimpieza'])
    ->middleware('auth')->name('habitaciones.iniciarLimpieza');

Route::post('/habitaciones/{habitacion}/mantenimiento-huesped', [HabitacionController::class, 'solicitarMantenimientoHuesped'])
    ->middleware('auth')->name('habitaciones.mantenimientoHuesped');

Route::get('/notificaciones/api', [NotificacionController::class, 'api'])
    ->middleware('auth')->name('notificaciones.api');

Route::post('/notificaciones/leer-todas', [NotificacionController::class, 'leerTodas'])
    ->middleware('auth')->name('notificaciones.leerTodas');

Route::prefix('disponibilidad')->middleware('auth')->group(function () {
    Route::get('/', [DisponibilidadController::class, 'index'])->name('disponibilidad.index');
    Route::get('/disponibles', [DisponibilidadController::class, 'disponibles'])->name('disponibilidad.disponibles');
    Route::get('/ocupadas', [DisponibilidadController::class, 'ocupadas'])->name('disponibilidad.ocupadas');
    Route::get('/no-disponibles', [DisponibilidadController::class, 'noDisponibles'])->name('disponibilidad.noDisponibles');
});

// Tareas de turno
Route::resource('tareas', App\Http\Controllers\TareaController::class)
    ->middleware(['auth', 'solo_admin:admin']);
Route::get('/calificaciones', [App\Http\Controllers\CalificacionController::class, 'index'])
    ->middleware(['auth', 'solo_admin'])->name('calificaciones.index');
Route::get('/mis-tareas', [App\Http\Controllers\TareaController::class, 'misTareas'])
    ->middleware('auth')->name('tareas.mis');
Route::post('/tareas/{tarea}/completar', [App\Http\Controllers\TareaController::class, 'toggleCompletacion'])
    ->middleware('auth')->name('tareas.completar');

// ── Portal Huésped — rutas fijas PRIMERO (antes del wildcard {empresa}) ────
Route::get('/huesped/portal', [HuespedPortalController::class, 'portal'])->name('huesped.portal');
Route::post('/huesped/solicitud', [HuespedPortalController::class, 'solicitud'])->name('huesped.solicitud');
Route::get('/huesped/cuenta', [HuespedPortalController::class, 'cuenta'])->name('huesped.cuenta');
Route::get('/huesped/logout', [HuespedPortalController::class, 'logout'])->name('huesped.logout');

// ── Admin Huésped (con auth) — también antes del wildcard ─────────────────
Route::middleware('auth')->group(function () {
    Route::get('/huesped/solicitudes', [HuespedPortalController::class, 'adminSolicitudes'])->name('huesped.solicitudes');
    Route::post('/huesped/solicitudes/{solicitudHuesped}/atender', [HuespedPortalController::class, 'atender'])->name('huesped.atender');
    Route::get('/huesped/qr-sheet', [HuespedPortalController::class, 'qrSheet'])->name('huesped.qrSheet');
});

// ── Tablet recepción (sin auth Laravel, protegida por PIN) ────────────────
Route::get('/huesped/tablet/{token}', [HuespedPortalController::class, 'tablet'])->name('huesped.tablet');
Route::post('/huesped/tablet/{token}/login', [HuespedPortalController::class, 'tabletLogin'])->name('huesped.tabletLogin');
Route::get('/huesped/tablet/{token}/logout', [HuespedPortalController::class, 'tabletLogout'])->name('huesped.tabletLogout');
Route::get('/huesped/tablet/{token}/json', [HuespedPortalController::class, 'tabletJson'])->name('huesped.tabletJson');
Route::post('/huesped/tablet/{token}/atender/{solicitudHuesped}', [HuespedPortalController::class, 'tabletAtender'])->name('huesped.tabletAtender');

// ── Admin: cambiar PIN tablet ──────────────────────────────────────────────
Route::post('/huesped/tablet-pin', [HuespedPortalController::class, 'tabletCambiarPin'])->middleware('auth')->name('huesped.tabletPin');

// ── Portal Huésped — QR único por hotel (wildcard al final) ───────────────
Route::get('/huesped/{empresa}', [HuespedPortalController::class, 'loginForm'])->name('huesped.loginForm');
Route::post('/huesped/{empresa}/login', [HuespedPortalController::class, 'login'])->name('huesped.login');

require __DIR__.'/auth.php';
