<?php

declare(strict_types=1);

namespace App\Controller;

use App\Exception\DuplicateNameException;
use App\Exception\ProductNotFoundException;
use App\Exception\ValidationException;
use App\Repository\ProductRepository;
use App\Service\ProductService;
use App\Support\Vat;
use App\TestProduct\TestProductSourceResolver;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\Exception\JsonException;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface as HttpClientExceptionInterface;

/*
 * Product endpoints. Reads go straight to the repository; writes go through the
 * ProductService (validate -> unique-name -> persist). The controller stays
 * thin: parse the request, delegate, map domain exceptions to status codes,
 * shape JSON.
 */
final class ProductController
{
    private const DEFAULT_PER_PAGE = 20;
    private const MAX_PER_PAGE = 100;

    public function __construct(
        private readonly ProductRepository $products,
        private readonly ProductService $service,
        private readonly TestProductSourceResolver $sources,
    ) {
    }

    public function createTest(Request $request): JsonResponse
    {
        $source = (string) $request->query->get('source', 'local');

        try {
            $attributes = $this->sources->resolve($source)->fetch();
        } catch (InvalidArgumentException $e) {
            return $this->error($e->getMessage(), Response::HTTP_BAD_REQUEST);
        } catch (HttpClientExceptionInterface) {
            return $this->error('Failed to fetch product from remote source', Response::HTTP_BAD_GATEWAY);
        }

        try {
            $product = $this->service->create($attributes);
        } catch (ValidationException $e) {
            return $this->validationError($e);
        } catch (DuplicateNameException $e) {
            return $this->error($e->getMessage(), Response::HTTP_CONFLICT);
        }

        $response = new JsonResponse($this->present($product), Response::HTTP_CREATED);
        $response->headers->set('Location', '/products/' . $product['id']);

        return $response;
    }

    public function create(Request $request): JsonResponse
    {
        try {
            $product = $this->service->create($this->body($request));
        } catch (JsonException) {
            return $this->error('Malformed JSON body', Response::HTTP_BAD_REQUEST);
        } catch (ValidationException $e) {
            return $this->validationError($e);
        } catch (DuplicateNameException $e) {
            return $this->error($e->getMessage(), Response::HTTP_CONFLICT);
        }

        $response = new JsonResponse($this->present($product), Response::HTTP_CREATED);
        $response->headers->set('Location', '/products/' . $product['id']);

        return $response;
    }

    public function update(Request $request, int $id): JsonResponse
    {
        try {
            $product = $this->service->update($id, $this->body($request));
        } catch (JsonException) {
            return $this->error('Malformed JSON body', Response::HTTP_BAD_REQUEST);
        } catch (ValidationException $e) {
            return $this->validationError($e);
        } catch (DuplicateNameException $e) {
            return $this->error($e->getMessage(), Response::HTTP_CONFLICT);
        } catch (ProductNotFoundException $e) {
            return $this->error($e->getMessage(), Response::HTTP_NOT_FOUND);
        }

        return new JsonResponse($this->present($product));
    }

    public function delete(int $id): JsonResponse
    {
        try {
            $this->service->delete($id);
        } catch (ProductNotFoundException $e) {
            return $this->error($e->getMessage(), Response::HTTP_NOT_FOUND);
        }

        return new JsonResponse(null, Response::HTTP_NO_CONTENT);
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

    /**
     * Decode the JSON request body to an array. Throws JsonException on
     * malformed JSON or a non-object body (toArray() ships with http-foundation).
     *
     * @return array<string,mixed>
     */
    private function body(Request $request): array
    {
        return $request->toArray();
    }

    private function error(string $message, int $status): JsonResponse
    {
        return new JsonResponse(['error' => $message], $status);
    }

    private function validationError(ValidationException $e): JsonResponse
    {
        return new JsonResponse(
            ['error' => 'Validation failed', 'details' => $e->getErrors()],
            Response::HTTP_UNPROCESSABLE_ENTITY,
        );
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
