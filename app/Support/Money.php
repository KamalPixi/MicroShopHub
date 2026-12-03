<?php

namespace App\Support;

final class Money
{
    public static function cents(int|float|string $amount): int
    {
        return (int) round((float) $amount * 100, 0, PHP_ROUND_HALF_UP);
    }

    public static function decimal(int $cents): string
    {
        return number_format($cents / 100, 2, '.', '');
    }

    public static function stripeUnits(int $cents, string $currency): ?int
    {
        $wholeUnits = ['BIF', 'CLP', 'DJF', 'GNF', 'JPY', 'KMF', 'KRW', 'MGA', 'PYG', 'RWF', 'UGX', 'VND', 'VUV', 'XAF', 'XOF', 'XPF'];

        if (in_array($currency, [...$wholeUnits, 'ISK'], true) && $cents % 100 !== 0) {
            return null;
        }

        return in_array($currency, $wholeUnits, true) ? intdiv($cents, 100) : $cents;
    }
}
