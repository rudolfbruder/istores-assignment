<?php

declare(strict_types=1);

namespace App\TestProduct;

use Symfony\Contracts\HttpClient\HttpClientInterface;

/*
 * Test-product source that fetches a single product from DummyJSON via
 * symfony/http-client (an allowed package) and maps it to our attributes —
 * the same mapping the CLI seeder uses. A non-success response or transport
 * error propagates as an HttpClient exception, which the controller turns into
 * a 502.
 */
final class DummyJsonTestProductSource implements TestProductSource
{
    use UniqueTestName;

    private const BASE_URL = 'https://dummyjson.com/products';
    private const CATALOG_SIZE = 194; // DummyJSON product ids run 1..194
    private const DEFAULT_VAT_RATE = 20;

    public function __construct(private readonly HttpClientInterface $httpClient)
    {
    }

    public function fetch(): array
    {
        $id = random_int(1, self::CATALOG_SIZE);

        $response = $this->httpClient->request('GET', self::BASE_URL . '/' . $id);
        // toArray() throws on a non-2xx status or undecodable body — that becomes
        // the 502 the controller maps. We don't swallow it here.
        $p = $response->toArray();

        return [
            'name'            => $this->uniqueName(trim((string) ($p['title'] ?? 'Untitled'))),
            'description'     => $p['description'] ?? null,
            'brand'           => trim((string) ($p['brand'] ?? '')) ?: 'Unknown',
            'category'        => (string) ($p['category'] ?? 'uncategorized'),
            'priceWithoutVat' => $p['price'] ?? 0,
            'vatRate'         => self::DEFAULT_VAT_RATE,
        ];
    }
}
