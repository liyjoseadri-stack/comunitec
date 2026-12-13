<?php

namespace App\Support;

use Illuminate\Support\Facades\Validator;

class CalculosCotizacion
{
    public const REGLA_PRECISION = 'decimal:0,2';

    public const REGLA_PRECIO_ENTERO = 'multiple_of:1';

    public const MENSAJE_PRECIO_ENTERO = 'Captura el precio en pesos enteros, sin centavos.';

    public static function tienePrecisionValida(mixed $valor): bool
    {
        return Validator::make(['valor' => $valor], [
            'valor' => [self::REGLA_PRECISION],
        ])->passes();
    }

    public static function descontar(float $importe, float $porcentaje): float
    {
        return round($importe * (1 - $porcentaje / 100), 2);
    }
}
