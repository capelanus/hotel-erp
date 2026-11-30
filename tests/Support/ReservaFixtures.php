<?php

namespace Tests\Support;

use App\Enums\EstadoReserva;
use App\Models\Cliente;
use App\Models\Empresa;
use App\Models\Estancia;
use App\Models\Habitacion;
use App\Models\Reserva;
use App\Models\Usuario;
use Carbon\Carbon;

/**
 * Fixtures compartidos por los tests de reservas. Pest carga todos los
 * archivos de tests en un mismo proceso, así que las funciones globales
 * chocan entre archivos; por eso esto es una clase.
 */
class ReservaFixtures
{
    public static function empresa(): Empresa
    {
        $e = Empresa::find(1);
        if (! $e) {
            $e = new Empresa(['nombre' => 'Mi Hostal Test']);
            $e->id = 1;
            $e->save();
        }
        return $e;
    }

    public static function usuario(string $rol = 'admin', string $nombre = 'Recep Test'): Usuario
    {
        self::empresa();
        return Usuario::create([
            'empresa_id' => 1,
            'nombre'     => $nombre,
            'email'      => uniqid('u') . '@test.local',
            'password'   => bcrypt('secret'),
            'rol'        => $rol,
        ]);
    }

    public static function habitacion(string $tipo = 'estandar', float $noche = 80, ?float $primera = 100, array $extra = []): Habitacion
    {
        self::empresa();
        return Habitacion::factory()->create(array_merge([
            'empresa_id' => 1, 'tipo' => $tipo, 'estado' => 'disponible',
            'precio_noche' => $noche, 'precio_primera_noche' => $primera,
        ], $extra));
    }

    public static function reserva(array $attrs = []): Reserva
    {
        self::empresa();
        $llegada = $attrs['fecha_llegada'] ?? Carbon::tomorrow()->toDateString();
        return Reserva::create(array_merge([
            'empresa_id'      => 1,
            'tipo_habitacion' => 'estandar',
            'nombre_huesped'  => 'Huésped Prueba',
            'telefono_huesped'=> '+51999888777',
            'num_pax'         => 2,
            'fecha_reserva'   => today()->toDateString(),
            'hora_reserva'    => '10:00:00',
            'fecha_llegada'   => $llegada,
            'hora_llegada'    => '13:00:00',
            'noches'          => 2,
            'precio_noche'    => 80,
            'total'           => 160,
            'adelanto'        => 0,
            'estado'          => EstadoReserva::Solicitada->value,
            'origen'          => 'whatsapp',
        ], $attrs));
    }

    public static function cliente(array $attrs = []): Cliente
    {
        self::empresa();
        return Cliente::create(array_merge([
            'empresa_id' => 1, 'nombre' => 'Huésped Prueba', 'numero_documento' => uniqid(),
        ], $attrs));
    }

    public static function estancia(Habitacion $hab, array $attrs = []): Estancia
    {
        $cliente = $attrs['cliente'] ?? self::cliente();
        unset($attrs['cliente']);
        return Estancia::create(array_merge([
            'empresa_id'     => 1,
            'cliente_id'     => $cliente->id,
            'habitacion_id'  => $hab->id,
            'checkin_fecha'  => today()->toDateString(),
            'checkin_hora'   => '14:00:00',
            'checkout_fecha' => today()->addDay()->toDateString(),
            'checkout_hora'  => '12:00:00',
            'estado'         => 'ocupada',
            'tipo_llegada'   => 'walkin',
            'num_huespedes'  => 2,
            'noches'         => 1,
            'monto_cancelado'=> 0,
        ], $attrs));
    }
}
