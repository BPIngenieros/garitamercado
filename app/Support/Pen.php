<?php

namespace App\Support;

class Pen
{
    public static function cents(string $amount): int
    {
        [$whole, $fraction] = array_pad(explode('.', str_replace(',', '.', $amount), 2), 2, '');

        return (int) $whole * 100 + (int) str_pad($fraction, 2, '0');
    }

    public static function format(int $cents): string
    {
        $absolute = abs($cents);

        return ($cents < 0 ? '−' : '').'S/ '.intdiv($absolute, 100).'.'.str_pad((string) ($absolute % 100), 2, '0', STR_PAD_LEFT);
    }
}
