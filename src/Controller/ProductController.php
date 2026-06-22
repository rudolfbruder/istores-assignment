<?php

declare(strict_types=1);

namespace App\Controller;

use App\Repository\ProductRepository;
use App\Support\Vat;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;

/*
 * Read endpoint for products. Parses query params, delegates the SQL to the
 * repository, computes price-with-VAT, and shapes the JSON response.
 */
final class ProductController
{
    private const DEFAULT_PER_PAGE = 20;
    private const MAX_PER_PAGE = 100;

    public function __construct(private readonly ProductRepository $products)
    {
    }

    public function list(Request $request): JsonResponse
    {
        $page = max(1, $request->query->getInt('page', 1));
        $perPage = $this->clampPerPage($request->query->getInt('perPage', self::DEFAULT_PER_PAGE));

        // Treat blank filter strings as absent.
        $category = $this->nullableQuery($request, 'category');
        $brand = $this->nullableQuery($request, 'brand');

        $offset = ($page - 1) * $perPage;
        $result = $this->products->paginate($perPage, $offset, $category, $brand);

        $data = array_map([$this, 'present'], $result['rows']);
        $total = $result['total'];

        return new JsonResponse([
            'data' => $data,
            'meta' => [
                'page'       => $page,
                'perPage'    => $perPage,
                'total'      => $total,
                'totalPages' => (int) ceil($total / $perPage),
            ],
        ]);
    }

    /**
     * Map a DB row (snake_case) to the API shape (camelCase) and add VAT.
     *
     * @param array<string,mixed> $row
     * @return array<string,mixed>
     */
    private function present(array $row): array
    {
        $priceWithoutVat = (float) $row['price_without_vat'];
        $vatRate = (float) $row['vat_rate'];

        return [
            'id'              => (int) $row['id'],
            'name'            => $row['name'],
            'description'     => $row['description'],
            'brand'           => $row['brand'],
            'category'        => $row['category'],
            'priceWithoutVat' => $priceWithoutVat,
            'vatRate'         => $vatRate,
            'priceWithVat'    => Vat::priceWithVat($priceWithoutVat, $vatRate),
        ];
    }

    private function clampPerPage(int $value): int
    {
        if ($value < 1) {
            return self::DEFAULT_PER_PAGE;
        }

        return min($value, self::MAX_PER_PAGE);
    }

    private function nullableQuery(Request $request, string $key): ?string
    {
        $value = $request->query->get($key);
        if ($value === null) {
            return null;
        }
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
