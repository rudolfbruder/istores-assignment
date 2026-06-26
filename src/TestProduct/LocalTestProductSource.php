<?php

declare(strict_types=1);

namespace App\TestProduct;

use RuntimeException;

/*
 * Test-product source backed by a bundled dataset (no network). Picks one
 * sample at random and gives it a unique name. Offline-safe default.
 */
final class LocalTestProductSource implements TestProductSource
{
    use UniqueTestName;

    public function __construct(private readonly string $datasetPath)
    {
    }

    public function fetch(): array
    {
        if (!is_file($this->datasetPath)) {
            throw new RuntimeException('Local product dataset not found');
        }

        /** @var list<array<string,mixed>> $products */
        $products = require $this->datasetPath;
        if ($products === []) {
            throw new RuntimeException('Local product dataset is empty');
        }

        $product = $products[random_int(0, count($products) - 1)];

        return [
            'name'            => $this->uniqueName((string) $product['name']),
            'description'     => $product['description'] ?? null,
            'brand'           => (string) $product['brand'],
            'category'        => (string) $product['category'],
            'priceWithoutVat' => $product['priceWithoutVat'],
            'vatRate'         => $product['vatRate'],
        ];
    }
}
