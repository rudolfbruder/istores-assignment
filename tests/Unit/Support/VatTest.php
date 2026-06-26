<?php

declare(strict_types=1);

namespace Tests\Unit\Support;

use App\Support\Vat;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class VatTest extends TestCase
{
    #[DataProvider('cases')]
    public function testPriceWithVat(int|float|string $net, int|float|string $rate, float $expected): void
    {
        self::assertSame($expected, Vat::priceWithVat($net, $rate));
    }

    /** @return array<string, array{0: int|float|string, 1: int|float|string, 2: float}> */
    public static function cases(): array
    {
        return [
            '20% on 9.99'        => [9.99, 20, 11.99],
            '20% on 100'         => [100, 20, 120.0],
            '0% leaves net'      => [50, 0, 50.0],
            '10% half-cent round'=> [12.0, 10, 13.2],
            'numeric strings'    => ['100.00', '20.00', 120.0],
            'rounds to 2dp'      => [9.999, 20, 12.0],
        ];
    }
}
