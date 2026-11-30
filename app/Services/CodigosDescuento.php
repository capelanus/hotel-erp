<?php

namespace App\Services;

use App\Models\CodigoDescuento;
use App\Models\Historial;
use App\Models\Reserva;
use App\Models\Usuario;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use App\Exceptions\CodigoDescuentoNoValido;
use RuntimeException;

/**
 * Códigos de descuento de un solo uso para la web.
 *
 * El canje es atómico: se marca el código como usado con un UPDATE
 * condicionado a que siga libre, así dos huéspedes que reservan a la vez
 * con el mismo código no pueden usarlo los dos.
 */
class CodigosDescuento
{
    public const PREFIJO = 'DESC-';

    // Sin 0/O ni 1/I/L: se dictan por WhatsApp o se copian de una foto.
    private const ALFABETO = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';
    private const LARGO    = 6;

    /** @return Collection<int, CodigoDescuento> */
    public function generar(float $porcentaje, int $cantidad, ?string $nota, ?Carbon $venceEl, ?Usuario $por): Collection
    {
        $creados = collect();
        for ($i = 0; $i < $cantidad; $i++) {
            $creados->push(CodigoDescuento::create([
                'empresa_id'    => $por?->empresa_id ?? 1,
                'codigo'        => $this->codigoNuevo(),
                'porcentaje'    => $porcentaje,
                'nota'          => $nota,
                'vence_el'      => $venceEl?->toDateString(),
                'creado_por_id' => $por?->id,
            ]));
        }

        Historial::log('codigo_descuento_creado',
            $cantidad . ' código(s) de ' . rtrim(rtrim(number_format($porcentaje, 2), '0'), '.') . ' % — '
            . $creados->pluck('codigo')->implode(', ') . ($nota ? ' · ' . $nota : ''));

        return $creados;
    }

    /** Acepta "desc-7k3qxp", "DESC 7K3QXP" o solo "7K3QXP". */
    public function normalizar(?string $texto): string
    {
        $limpio = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) $texto));
        if (str_starts_with($limpio, 'DESC')) {
            $limpio = substr($limpio, 4);
        }

        return $limpio === '' ? '' : self::PREFIJO . $limpio;
    }

    public function buscar(?string $texto): ?CodigoDescuento
    {
        $codigo = $this->normalizar($texto);

        return $codigo === '' ? null : CodigoDescuento::where('codigo', $codigo)->first();
    }

    /** El código si sirve; si no, CodigoDescuentoNoValido con el motivo para el huésped. */
    public function vigente(?string $texto): CodigoDescuento
    {
        $c = $this->buscar($texto);

        return match ($c?->estado()) {
            null                         => throw new CodigoDescuentoNoValido('Ese código no existe. Revisa que esté bien escrito.'),
            CodigoDescuento::USADO       => throw new CodigoDescuentoNoValido('Ese código ya se usó.'),
            CodigoDescuento::VENCIDO     => throw new CodigoDescuentoNoValido('Ese código venció.'),
            CodigoDescuento::ANULADO     => throw new CodigoDescuentoNoValido('Ese código ya no es válido.'),
            default                      => $c,
        };
    }

    /** Lo marca como usado por esta reserva, solo si nadie lo usó antes. */
    public function canjear(CodigoDescuento $codigo, Reserva $reserva): void
    {
        $hoy = Carbon::today('America/Lima')->toDateString();

        $afectados = CodigoDescuento::whereKey($codigo->id)
            ->whereNull('usado_at')
            ->whereNull('anulado_at')
            ->where(fn ($q) => $q->whereNull('vence_el')->orWhere('vence_el', '>=', $hoy))
            ->update(['usado_at' => now(), 'reserva_id' => $reserva->id]);

        if ($afectados !== 1) {
            throw new CodigoDescuentoNoValido('Ese código acaba de usarse en otra reserva.');
        }
    }

    public function anular(CodigoDescuento $codigo, ?Usuario $por): void
    {
        if ($codigo->usado_at !== null) {
            throw new RuntimeException('Un código ya usado no se puede anular.');
        }
        $codigo->update(['anulado_at' => now(), 'anulado_por_id' => $por?->id]);
        Historial::log('codigo_descuento_anulado', "Código {$codigo->codigo} ({$codigo->porcentajeTexto()}) anulado");
    }

    private function codigoNuevo(): string
    {
        do {
            $c = self::PREFIJO;
            for ($i = 0; $i < self::LARGO; $i++) {
                $c .= self::ALFABETO[random_int(0, strlen(self::ALFABETO) - 1)];
            }
        } while (CodigoDescuento::where('codigo', $c)->exists());

        return $c;
    }
}
