<?php

declare(strict_types=1);

namespace App\Support;

/*
 * VAT computation. Kept as a pure, side-effect-free helper so the rule lives in
 * one place and is trivially testable. The rate is stored/passed as a percent
 * (e.g. 20.00 means 20%).
 */
final class Vat
{
    public static function priceWithVat(int|float|string $net, int|float|string $rate): float
    {
        return round((float) $net * (1 + (float) $rate / 100), 2);
    }
}
