<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Ajuste extends Model
{
    protected $table = 'ajustes';
    protected $primaryKey = 'clave';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = ['clave', 'valor', 'actualizado_por'];

    private const CACHE_KEY = 'ajustes_todos';

    /** Campos editables desde /ajustes, con su valor por defecto. */
    public const CAMPOS = [
        'yape_numero'            => ['label' => 'Número de Yape / Plin',        'tipo' => 'text',   'default' => ''],
        'yape_titular'           => ['label' => 'Titular del Yape / Plin',      'tipo' => 'text',   'default' => ''],
        'banco_nombre'           => ['label' => 'Banco',                        'tipo' => 'text',   'default' => ''],
        'banco_cuenta'           => ['label' => 'Número de cuenta',             'tipo' => 'text',   'default' => ''],
        'banco_cci'              => ['label' => 'CCI (interbancario)',          'tipo' => 'text',   'default' => ''],
        'banco_titular'          => ['label' => 'Titular de la cuenta',         'tipo' => 'text',   'default' => ''],
        'no_show_horas'          => ['label' => 'Horas de tolerancia para el no-show', 'tipo' => 'numero', 'default' => null],
        'adelanto_limite_horas'  => ['label' => 'Horas de plazo para el adelanto',      'tipo' => 'numero', 'default' => null],
        'webhook_url'            => ['label' => 'URL del webhook de n8n',              'tipo' => 'url',    'default' => ''],

        /* Datos que salen impresos en el voucher que se le manda al huésped.
           Viven aquí y no en el código para que recepción pueda corregir la
           dirección o pegar el enlace real de Google Maps sin tocar nada. */
        'hotel_direccion'  => ['label' => 'Dirección del hostel',           'tipo' => 'text', 'default' => 'Av. Ejemplo 123, Lima, Perú'],
        'hotel_referencia' => ['label' => 'Referencia para llegar',         'tipo' => 'text', 'default' => ''],
        'hotel_telefono'   => ['label' => 'Teléfono / WhatsApp del hostel', 'tipo' => 'text', 'default' => '+51 999 999 999'],
        'hotel_maps_url'   => ['label' => 'Enlace de Google Maps',          'tipo' => 'url',  'default' => ''],
        'hotel_waze_url'   => ['label' => 'Enlace de Waze',                 'tipo' => 'url',  'default' => ''],
        'hotel_checkin'    => ['label' => 'Hora de check-in',               'tipo' => 'text', 'default' => '13:00'],
        'hotel_checkout'   => ['label' => 'Hora de check-out',              'tipo' => 'text', 'default' => '12:00'],
    ];

    /** Dirección del hostel tal como va en el voucher y en los mensajes. */
    public static function direccion(): string
    {
        return (string) self::get('hotel_direccion', self::CAMPOS['hotel_direccion']['default']);
    }

    /**
     * Enlace para llegar. Si el hotel pegó el suyo en Ajustes se usa ese
     * (siempre es mejor: apunta al punto exacto). Si no, se arma una búsqueda
     * por dirección, que es lo que haría el huésped a mano.
     */
    public static function mapsUrl(): string
    {
        return (string) (self::get('hotel_maps_url')
            ?: 'https://www.google.com/maps/search/?api=1&query=' . urlencode(self::direccion()));
    }

    public static function wazeUrl(): string
    {
        return (string) (self::get('hotel_waze_url')
            ?: 'https://waze.com/ul?q=' . urlencode(self::direccion()) . '&navigate=yes');
    }

    public static function telefonoHotel(): string
    {
        return (string) self::get('hotel_telefono', self::CAMPOS['hotel_telefono']['default']);
    }

    public static function horaCheckin(): string
    {
        return (string) self::get('hotel_checkin', self::CAMPOS['hotel_checkin']['default']);
    }

    public static function horaCheckout(): string
    {
        return (string) self::get('hotel_checkout', self::CAMPOS['hotel_checkout']['default']);
    }

    public static function todos(): array
    {
        return Cache::remember(self::CACHE_KEY, 3600, fn () => static::pluck('valor', 'clave')->all());
    }

    public static function get(string $clave, mixed $default = null): mixed
    {
        $valor = self::todos()[$clave] ?? null;
        return ($valor === null || $valor === '') ? $default : $valor;
    }

    public static function set(string $clave, mixed $valor, ?string $por = null): void
    {
        static::updateOrCreate(
            ['clave' => $clave],
            ['valor' => ($valor === '' ? null : $valor), 'actualizado_por' => $por]
        );
        Cache::forget(self::CACHE_KEY);
    }

    /** Horas de tolerancia del no-show: ajuste del hotel o el default de config. */
    public static function horasNoShow(): int
    {
        return max(0, (int) self::get('no_show_horas', config('reservas.no_show_horas', 6)));
    }

    /** Horas de plazo para recibir el adelanto. */
    public static function horasLimiteAdelanto(): int
    {
        return max(1, (int) self::get('adelanto_limite_horas', config('reservas.adelanto_limite_horas', 24)));
    }

    /**
     * Token de las URLs iCal que se pegan en el extranet de Booking. No es
     * un secreto de seguridad fuerte: solo evita que la URL sea adivinable.
     * Se genera solo la primera vez que hace falta.
     */
    public static function tokenIcal(): string
    {
        $token = self::get('ical_export_token');

        if (! $token) {
            $token = \Illuminate\Support\Str::random(32);
            self::set('ical_export_token', $token, 'sistema');
        }

        return $token;
    }

    public static function regenerarTokenIcal(?string $por = null): string
    {
        $token = \Illuminate\Support\Str::random(32);
        self::set('ical_export_token', $token, $por);

        return $token;
    }

    /** true si hay al menos un medio de cobro configurado para las plantillas. */
    public static function tieneDatosDeCobro(): bool
    {
        return (bool) (self::get('yape_numero') || self::get('banco_cuenta') || self::get('banco_cci'));
    }

    /** Bloque de texto con los datos de cobro, para el mensaje de WhatsApp. */
    public static function textoDatosDeCobro(): string
    {
        $lineas = [];
        if ($yape = self::get('yape_numero')) {
            $titular = self::get('yape_titular');
            $lineas[] = '📲 Yape / Plin: ' . $yape . ($titular ? ' (' . $titular . ')' : '');
        }
        if ($cuenta = self::get('banco_cuenta')) {
            $lineas[] = '🏦 ' . trim((self::get('banco_nombre') ?: 'Cuenta') . ': ' . $cuenta);
        }
        if ($cci = self::get('banco_cci')) {
            $lineas[] = '🔁 CCI: ' . $cci;
        }
        if ($titularBanco = self::get('banco_titular')) {
            $lineas[] = '👤 Titular: ' . $titularBanco;
        }
        return implode("\n", $lineas);
    }
}
