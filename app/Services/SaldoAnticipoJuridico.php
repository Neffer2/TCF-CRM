<?php

namespace App\Services;

use App\Models\OrdenCompra;
use Illuminate\Validation\ValidationException;

class SaldoAnticipoJuridico
{
    // Los anticipos rechazados y anulados no consumen saldo.
    public static function comprometido(OrdenCompra $orden, $exceptoId = null): float
    {
        return (float) $orden->anticipos()
            ->whereNotIn('estado_id', [6, 7])
            ->when($exceptoId, fn ($q) => $q->where('id', '!=', $exceptoId))
            ->sum('total_anticipo');
    }

    // Se invoca dentro de una transacción con la OC bloqueada.
    public static function calcular(OrdenCompra $orden, $porcentaje, $exceptoId = null): float
    {
        if (! is_numeric($porcentaje) || $porcentaje < 0.01 || $porcentaje > 100
            || abs((float) $porcentaje - round((float) $porcentaje, 2)) > 0.0000001) {
            throw ValidationException::withMessages([
                'porcentaje_anticipo' => 'Ingresa un porcentaje entre 0,01 y 100 con máximo dos decimales.',
            ]);
        }

        $valor = round((float) $orden->ordenItems()->sum('vtotal_oc'), 2);
        $saldo = round($valor - self::comprometido($orden, $exceptoId), 2);
        $total = round($valor * ((float) $porcentaje / 100), 2);

        if ($total <= 0 || $total > $saldo) {
            throw ValidationException::withMessages([
                'porcentaje_anticipo' => 'El anticipo supera el saldo disponible de la OC ($ '
                    . number_format(max(0, $saldo), 2, ',', '.') . ') o su valor es cero.',
            ]);
        }

        return $total;
    }
}
