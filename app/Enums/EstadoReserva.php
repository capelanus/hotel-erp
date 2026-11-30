<?php

namespace App\Enums;

enum EstadoReserva: string
{
    case Solicitada        = 'solicitada';
    case Confirmada        = 'confirmada';
    case Recordada         = 'recordada';
    case Llego             = 'llego';
    case NoShow            = 'no_show';
    case CanceladaConCargo = 'cancelada_con_cargo';
    case CanceladaSinCargo = 'cancelada_sin_cargo';

    /** Transiciones permitidas. Un estado ausente aquí es terminal. */
    private const TRANSICIONES = [
        'solicitada' => ['confirmada', 'recordada', 'llego', 'no_show', 'cancelada_con_cargo', 'cancelada_sin_cargo'],
        'confirmada' => ['recordada', 'llego', 'no_show', 'cancelada_con_cargo', 'cancelada_sin_cargo'],
        'recordada'  => ['llego', 'no_show', 'cancelada_con_cargo', 'cancelada_sin_cargo'],
        // El huésped llegó después de que el job nocturno lo marcara no-show.
        'no_show'    => ['llego'],
    ];

    /** @return string[] */
    public static function activos(): array
    {
        return [self::Solicitada->value, self::Confirmada->value, self::Recordada->value];
    }

    /** @return string[] */
    public static function cancelados(): array
    {
        return [self::CanceladaConCargo->value, self::CanceladaSinCargo->value];
    }

    /** Estados en los que la reserva sigue esperando al huésped o ya llegó. */
    public static function noCancelados(): array
    {
        return [
            self::Solicitada->value, self::Confirmada->value, self::Recordada->value,
            self::Llego->value, self::NoShow->value,
        ];
    }

    public function esActiva(): bool
    {
        return in_array($this->value, self::activos(), true);
    }

    public function esCancelada(): bool
    {
        return in_array($this->value, self::cancelados(), true);
    }

    public function esTerminal(): bool
    {
        return ! isset(self::TRANSICIONES[$this->value]);
    }

    public function puedeIrA(self $destino): bool
    {
        return in_array($destino->value, self::TRANSICIONES[$this->value] ?? [], true);
    }

    /** @return self[] */
    public function destinosPosibles(): array
    {
        return array_map(fn (string $v) => self::from($v), self::TRANSICIONES[$this->value] ?? []);
    }

    public function label(): string
    {
        return match ($this) {
            self::Solicitada        => 'Solicitada',
            self::Confirmada        => 'Confirmada',
            self::Recordada         => 'Recordada',
            self::Llego             => 'Check-in realizado',
            self::NoShow            => 'No-show',
            self::CanceladaConCargo => 'Cancelada con cargo',
            self::CanceladaSinCargo => 'Cancelada sin cargo',
        };
    }

    public function labelCorto(): string
    {
        return match ($this) {
            self::Llego             => 'Check-in',
            self::CanceladaConCargo => 'Cancel. c/cargo',
            self::CanceladaSinCargo => 'Cancel. s/cargo',
            default                 => $this->label(),
        };
    }

    /** @return array{bg:string,c:string,b:string} */
    public function color(): array
    {
        return match ($this) {
            self::Solicitada        => ['bg' => '#fef4cc', 'c' => '#7a5800', 'b' => '#D4AA6E'],
            self::Confirmada        => ['bg' => '#d6f0e2', 'c' => '#1e5c38', 'b' => '#b0ddc4'],
            self::Recordada         => ['bg' => '#e3f0fb', 'c' => '#1a3d6e', 'b' => '#93B4D4'],
            self::Llego             => ['bg' => '#d4e6f7', 'c' => '#1a3d6e', 'b' => '#8bb8e8'],
            self::NoShow            => ['bg' => '#EDE3D4', 'c' => '#4A3728', 'b' => '#DDD0C0'],
            self::CanceladaConCargo => ['bg' => '#fce4ec', 'c' => '#8c2240', 'b' => '#f0b3c7'],
            self::CanceladaSinCargo => ['bg' => '#f3e8ee', 'c' => '#6b4a5a', 'b' => '#dcc6d0'],
        };
    }
}
