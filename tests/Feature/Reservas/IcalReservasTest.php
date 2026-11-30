<?php

use App\Models\IcalFeed;
use App\Models\Reserva;
use App\Services\IcalReservas;
use App\Services\TarifarioService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
use Tests\Support\ReservaFixtures as F;

beforeEach(function () {
    Carbon::setTestNow(Carbon::parse('2026-10-05 12:00:00', 'America/Lima'));
    $this->feed = IcalFeed::create(['tipo' => 'estandar', 'url' => 'https://booking.test/estandar.ics', 'activo' => true]);
    $this->svc  = app(IcalReservas::class);
});

afterEach(fn () => Carbon::setTestNow());

function evento(string $uid, string $inicio, string $fin, ?string $resumen = null): array
{
    return [
        'uid'     => $uid,
        'inicio'  => Carbon::parse($inicio)->startOfDay(),
        'fin'     => Carbon::parse($fin)->startOfDay(),
        'resumen' => $resumen,
    ];
}

function ics(array $eventos): string
{
    $lineas = ['BEGIN:VCALENDAR', 'VERSION:2.0'];
    foreach ($eventos as [$uid, $inicio, $fin, $resumen]) {
        $lineas[] = 'BEGIN:VEVENT';
        $lineas[] = 'UID:' . $uid;
        $lineas[] = 'DTSTART;VALUE=DATE:' . Carbon::parse($inicio)->format('Ymd');
        $lineas[] = 'DTEND;VALUE=DATE:' . Carbon::parse($fin)->format('Ymd');
        if ($resumen) {
            $lineas[] = 'SUMMARY:' . $resumen;
        }
        $lineas[] = 'END:VEVENT';
    }
    $lineas[] = 'END:VCALENDAR';

    return implode("\r\n", $lineas);
}

test('cada evento del feed se convierte en una reserva confirmada de Booking', function () {
    F::habitacion('estandar', 80, 100);

    $resumen = $this->svc->sincronizar($this->feed, [
        evento('evt-1@booking.com', '2026-10-20', '2026-10-23', 'CLOSED - Not available'),
    ]);

    expect($resumen['creadas'])->toBe(1);

    $r = Reserva::where('ical_uid', 'evt-1@booking.com')->first();
    expect($r)->not->toBeNull();
    expect($r->estado)->toBe('confirmada');
    expect($r->origen)->toBe('booking');
    expect($r->tipo_habitacion)->toBe('estandar');
    expect($r->fecha_llegada->toDateString())->toBe('2026-10-20');
    expect((int) $r->noches)->toBe(3);
    expect($r->habitacion_id)->toBeNull();
    expect((float) $r->total)->toBe(260.0); // 100 + 80 + 80, precio de lista
    expect($r->transiciones)->toHaveCount(1);
});

test('el nombre genérico de Booking no se usa como nombre de huésped', function () {
    F::habitacion('estandar', 80, 100);

    $this->svc->sincronizar($this->feed, [
        evento('a@b.com', '2026-10-20', '2026-10-21', 'CLOSED - Not available'),
        evento('b@b.com', '2026-10-22', '2026-10-23', 'Maria Rodriguez'),
        evento('c@b.com', '2026-10-24', '2026-10-25'),
    ]);

    expect(Reserva::where('ical_uid', 'a@b.com')->value('nombre_huesped'))->toBe('Booking.com');
    expect(Reserva::where('ical_uid', 'b@b.com')->value('nombre_huesped'))->toBe('Maria Rodriguez');
    expect(Reserva::where('ical_uid', 'c@b.com')->value('nombre_huesped'))->toBe('Booking.com');
});

test('sincronizar dos veces no duplica: actualiza si cambian las fechas', function () {
    F::habitacion('estandar', 80, 100);

    $this->svc->sincronizar($this->feed, [evento('evt-1', '2026-10-20', '2026-10-22')]);
    $resumen = $this->svc->sincronizar($this->feed, [evento('evt-1', '2026-10-21', '2026-10-24')]);

    expect(Reserva::whereNotNull('ical_uid')->count())->toBe(1);
    expect($resumen['actualizadas'])->toBe(1);

    $r = Reserva::where('ical_uid', 'evt-1')->first();
    expect($r->fecha_llegada->toDateString())->toBe('2026-10-21');
    expect((int) $r->noches)->toBe(3);
    expect($r->seguimientos->first()->nota)->toContain('cambió las fechas');
});

test('sin cambios no se toca nada', function () {
    F::habitacion('estandar', 80, 100);
    $this->svc->sincronizar($this->feed, [evento('evt-1', '2026-10-20', '2026-10-22')]);

    $resumen = $this->svc->sincronizar($this->feed, [evento('evt-1', '2026-10-20', '2026-10-22')]);

    expect($resumen)->toMatchArray(['creadas' => 0, 'actualizadas' => 0, 'canceladas' => 0, 'conservadas' => 1]);
});

test('lo que desaparece del feed se cancela sin cargo', function () {
    F::habitacion('estandar', 80, 100);
    $this->svc->sincronizar($this->feed, [
        evento('evt-1', '2026-10-20', '2026-10-22'),
        evento('evt-2', '2026-10-25', '2026-10-27'),
    ]);

    $resumen = $this->svc->sincronizar($this->feed, [evento('evt-1', '2026-10-20', '2026-10-22')]);

    expect($resumen['canceladas'])->toBe(1);
    $cancelada = Reserva::where('ical_uid', 'evt-2')->first();
    expect($cancelada->estado)->toBe('cancelada_sin_cargo');
    expect($cancelada->motivo_cancelacion)->toContain('Booking.com');
    expect(Reserva::where('ical_uid', 'evt-1')->value('estado'))->toBe('confirmada');
});

test('una reserva de Booking con check-in hecho no la cancela el feed', function () {
    $hab = F::habitacion('estandar', 80, 100);
    $this->svc->sincronizar($this->feed, [evento('evt-1', '2026-10-20', '2026-10-22')]);

    $r = Reserva::where('ical_uid', 'evt-1')->first();
    $estancia = F::estancia($hab);
    app(\App\Services\ReservaLifecycle::class)->registrarLlegada($r, $estancia, null);

    $this->svc->sincronizar($this->feed, []);

    expect($r->fresh()->estado)->toBe('llego');
});

test('si alguien registró dinero, no se cancela sola: avisa en la bitácora', function () {
    F::habitacion('estandar', 80, 100);
    $u = F::usuario();
    $this->svc->sincronizar($this->feed, [evento('evt-1', '2026-10-20', '2026-10-22')]);
    $r = Reserva::where('ical_uid', 'evt-1')->first();
    app(\App\Services\ReservaLifecycle::class)->agregarAbono($r, 50, 'efectivo', null, $u);

    $resumen = $this->svc->sincronizar($this->feed, []);

    expect($resumen['canceladas'])->toBe(0);
    expect($r->fresh()->estado)->toBe('confirmada');
    expect($r->fresh()->seguimientos->first()->nota)->toContain('dinero abonado');
});

test('las reservas importadas bloquean cupo una sola vez (sin doble conteo)', function () {
    F::habitacion('estandar', 80, 100, ['numero' => '201']);
    F::habitacion('estandar', 80, 100, ['numero' => '202']);

    $this->svc->sincronizar($this->feed, [evento('evt-1', '2026-10-20', '2026-10-22')]);

    $inv = app(TarifarioService::class)->inventario(Carbon::parse('2026-10-20'), Carbon::parse('2026-10-22'));

    expect($inv['estandar']['capacidad'])->toBe(2);
    expect($inv['estandar']['libres'])->toBe(1);
});

test('las de Booking no ensucian la bandeja de sin adelanto ni la de recordatorios', function () {
    F::habitacion('estandar', 80, 100);
    $this->svc->sincronizar($this->feed, [evento('evt-1', '2026-10-06', '2026-10-08')]);

    $seg = app(\App\Services\ReservaSeguimientoService::class);

    expect($seg->sinAdelantoQuery()->count())->toBe(0);
    expect($seg->mananaSinRecordarQuery()->count())->toBe(0);
});

test('borrar el feed cancela las reservas que había traído', function () {
    F::habitacion('estandar', 80, 100);
    $admin = F::usuario();
    $this->svc->sincronizar($this->feed, [evento('evt-1', '2026-10-20', '2026-10-22')]);

    $this->actingAs($admin)->post(route('web.ical.guardar', 'estandar'), ['url' => ''])->assertRedirect();

    expect(Reserva::where('ical_uid', 'evt-1')->value('estado'))->toBe('cancelada_sin_cargo');
    expect(IcalFeed::where('tipo', 'estandar')->exists())->toBeFalse();
});

test('desactivar el feed deja de sincronizar pero conserva lo ya vendido', function () {
    F::habitacion('estandar', 80, 100);
    $this->svc->sincronizar($this->feed, [evento('evt-1', '2026-10-20', '2026-10-22')]);
    $this->feed->update(['activo' => false]);

    Http::fake(['*' => Http::response(ics([]), 200)]);
    $this->artisan('ical:sync')->assertSuccessful();

    // La venta de Booking sigue en pie y sigue bloqueando: para soltarla
    // hay que borrar el feed, no solo desactivarlo.
    expect(Reserva::where('ical_uid', 'evt-1')->value('estado'))->toBe('confirmada');
    expect(app(TarifarioService::class)->inventario(Carbon::parse('2026-10-20'), Carbon::parse('2026-10-22'))['estandar']['libres'])->toBe(0);
});

test('de punta a punta: ical:sync deja las reservas creadas', function () {
    F::habitacion('estandar', 80, 100);
    Http::fake(['*' => Http::response(ics([
        ['evt-1@booking.com', '2026-10-20', '2026-10-23', 'CLOSED - Not available'],
        ['evt-2@booking.com', '2026-11-01', '2026-11-03', null],
    ]), 200)]);

    $this->artisan('ical:sync')->assertSuccessful();

    expect(Reserva::whereNotNull('ical_uid')->count())->toBe(2);
    expect($this->feed->fresh()->ultima_sync_ok_at)->not->toBeNull();
    expect($this->feed->fresh()->bloqueos()->count())->toBe(2);
});

test('si el feed falla, las reservas ya importadas siguen en pie', function () {
    F::habitacion('estandar', 80, 100);
    $this->svc->sincronizar($this->feed, [evento('evt-1', '2026-10-20', '2026-10-22')]);

    Http::fake(['*' => Http::response('error', 500)]);
    $this->artisan('ical:sync')->assertSuccessful();

    expect(Reserva::where('ical_uid', 'evt-1')->value('estado'))->toBe('confirmada');
    expect($this->feed->fresh()->ultimo_error)->toContain('HTTP 500');
    expect(\App\Models\Notificacion::where('tipo', 'ical_error')->count())->toBe(1);
});
