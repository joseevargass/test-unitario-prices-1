<?php

namespace App\Http\Controllers;

use InvalidArgumentException;

class PriceController extends Controller
{
    /**
     * Convierte una cantidad entre euros (EUR) y dólares (USD).
     */
    public function convert(float $amount, string $from, string $to): float
    {
        $this->ensureValidAmount($amount);

        $rate = config()->float('prices.eur_to_usd');

        if ($rate <= 0) {
            throw new InvalidArgumentException('El tipo de cambio debe ser mayor que cero.');
        }

        $result = match ([$from, $to]) {
            ['EUR', 'USD'] => $amount * $rate,
            ['USD', 'EUR'] => $amount / $rate,
            default => throw new InvalidArgumentException('Solo se puede convertir de EUR a USD o de USD a EUR.'),
        };

        return round($result, 2);
    }

    /**
     * Calcula el dinero que se descuenta de un precio.
     */
    public function discountAmount(float $price, float $percentage): float
    {
        $this->ensureValidAmount($price);

        if (! is_finite($percentage) || $percentage < 0 || $percentage > 100) {
            throw new InvalidArgumentException('El descuento debe estar entre 0 y 100.');
        }

        return round($price * $percentage / 100, 2);
    }

    /**
     * Calcula el precio final después de aplicar el descuento.
     */
    public function finalPrice(float $price, float $percentage): float
    {
        return round($price - $this->discountAmount($price, $percentage), 2);
    }

    /**
     * Rechaza cantidades negativas, infinitas o que no son un número (NAN).
     */
    private function ensureValidAmount(float $amount): void
    {
        if (! is_finite($amount) || $amount < 0) {
            throw new InvalidArgumentException('La cantidad debe ser un número mayor o igual que cero.');
        }
    }
}
