<?php

declare(strict_types=1);

namespace App;

use PDO;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/*
 * Dev seeder: pulls sample products from DummyJSON and inserts them.
 * Uses symfony/http-client (one of the four allowed packages) for the HTTP
 * call — the Laravel equivalent of Http::get(). Not part of the request path;
 * driven by bin/seed.php.
 */
final class ProductSeeder
{
    private const SOURCE_URL = 'https://dummyjson.com/products';
    private const DEFAULT_VAT_RATE = '20.00';

    public function __construct(
        private readonly PDO $pdo,
        private readonly HttpClientInterface $httpClient,
    ) {
    }

    /**
     * Fetch and insert products.
     *
     * @return array{inserted:int, skipped:int, fetched:int}
     */
    public function seed(int $limit = 100): array
    {
        $products = $this->fetch($limit);

        $insert = $this->pdo->prepare(
            'INSERT INTO products (name, description, brand, category, price_without_vat, vat_rate)
             VALUES (:name, :description, :brand, :category, :price_without_vat, :vat_rate)'
        );

        $existing = $this->existingNames();
        $inserted = 0;
        $skipped = 0;

        foreach ($products as $p) {
            $name = trim((string) ($p['title'] ?? ''));
            if ($name === '' || isset($existing[$name])) {
                $skipped++;
                continue;
            }

            $insert->execute([
                'name'              => $name,
                'description'       => $p['description'] ?? null,
                'brand'             => trim((string) ($p['brand'] ?? '')) ?: 'Unknown',
                'category'          => (string) ($p['category'] ?? 'uncategorized'),
                'price_without_vat' => number_format((float) ($p['price'] ?? 0), 2, '.', ''),
                'vat_rate'          => self::DEFAULT_VAT_RATE,
            ]);

            $existing[$name] = true; // guard against duplicates within the batch too
            $inserted++;
        }

        return ['inserted' => $inserted, 'skipped' => $skipped, 'fetched' => count($products)];
    }

    /**
     * @return list<array<string,mixed>>
     */
    private function fetch(int $limit): array
    {
        $response = $this->httpClient->request('GET', self::SOURCE_URL, [
            'query' => ['limit' => $limit],
        ]);

        $data = $response->toArray();

        return $data['products'] ?? [];
    }

    /**
     * @return array<string,true> set of existing product names
     */
    private function existingNames(): array
    {
        $names = $this->pdo->query('SELECT name FROM products')->fetchAll(PDO::FETCH_COLUMN);

        return array_fill_keys($names, true);
    }
}
