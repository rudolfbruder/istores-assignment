<?php

declare(strict_types=1);

namespace Tests\Unit\TestProduct;

use App\TestProduct\DummyJsonTestProductSource;
use App\TestProduct\LocalTestProductSource;
use App\TestProduct\TestProductSourceResolver;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;

final class TestProductSourceResolverTest extends TestCase
{
    private function resolver(): TestProductSourceResolver
    {
        return new TestProductSourceResolver(
            new LocalTestProductSource(__DIR__ . '/../../../resources/local-products.php'),
            new DummyJsonTestProductSource(new MockHttpClient()),
        );
    }

    public function testResolvesLocal(): void
    {
        self::assertInstanceOf(LocalTestProductSource::class, $this->resolver()->resolve('local'));
    }

    public function testResolvesDummyJson(): void
    {
        self::assertInstanceOf(DummyJsonTestProductSource::class, $this->resolver()->resolve('dummyjson'));
    }

    public function testUnknownSourceThrows(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->resolver()->resolve('bogus');
    }
}
