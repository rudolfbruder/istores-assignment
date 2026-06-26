<?php

declare(strict_types=1);

namespace Tests\Unit\TestProduct;

use App\TestProduct\LocalTestProductSource;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class LocalTestProductSourceTest extends TestCase
{
    private const DATASET = __DIR__ . '/../../../resources/local-products.php';

    public function testFetchReturnsAProductWithRequiredKeys(): void
    {
        $product = (new LocalTestProductSource(self::DATASET))->fetch();

        foreach (['name', 'description', 'brand', 'category', 'priceWithoutVat', 'vatRate'] as $key) {
            self::assertArrayHasKey($key, $product);
        }
    }

    public function testNameGetsUniqueSuffix(): void
    {
        $source = new LocalTestProductSource(self::DATASET);

        self::assertMatchesRegularExpression('/ \(test [0-9a-f]{6}\)$/', $source->fetch()['name']);
        // Two fetches should not collide on the name.
        self::assertNotSame($source->fetch()['name'], $source->fetch()['name']);
    }

    public function testMissingDatasetThrows(): void
    {
        $this->expectException(RuntimeException::class);
        (new LocalTestProductSource('/no/such/file.php'))->fetch();
    }
}
