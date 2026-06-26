<?php

declare(strict_types=1);

namespace Tests\Unit\TestProduct;

use App\TestProduct\DummyJsonTestProductSource;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;

final class DummyJsonTestProductSourceTest extends TestCase
{
    public function testMapsDummyJsonFields(): void
    {
        $client = new MockHttpClient(new MockResponse(json_encode([
            'title'       => 'Essence Mascara',
            'description' => 'A mascara',
            'brand'       => 'Essence',
            'category'    => 'beauty',
            'price'       => 9.99,
        ], JSON_THROW_ON_ERROR)));

        $product = (new DummyJsonTestProductSource($client))->fetch();

        self::assertStringStartsWith('Essence Mascara (test ', $product['name']);
        self::assertSame('A mascara', $product['description']);
        self::assertSame('Essence', $product['brand']);
        self::assertSame('beauty', $product['category']);
        self::assertSame(9.99, $product['priceWithoutVat']);
        self::assertSame(20, $product['vatRate']);
    }

    public function testMissingBrandFallsBackToUnknown(): void
    {
        $client = new MockHttpClient(new MockResponse(json_encode([
            'title' => 'No Brand Item',
            'price' => 5,
        ], JSON_THROW_ON_ERROR)));

        $product = (new DummyJsonTestProductSource($client))->fetch();

        self::assertSame('Unknown', $product['brand']);
        self::assertSame('uncategorized', $product['category']);
    }

    public function testNonSuccessStatusThrows(): void
    {
        $client = new MockHttpClient(new MockResponse('error', ['http_code' => 500]));

        $this->expectException(ExceptionInterface::class);
        (new DummyJsonTestProductSource($client))->fetch();
    }
}
