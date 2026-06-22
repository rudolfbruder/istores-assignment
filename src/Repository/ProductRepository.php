<?php

declare(strict_types=1);

namespace App\Repository;

use PDO;

/*
 * Raw, parameterized PDO reads for products. No ORM. Filters are built
 * dynamically from whichever params are present, but every value is bound —
 * never interpolated into the SQL string.
 */
final class ProductRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    /**
     * Paginated, filtered list of products plus the total matching count.
     *
     * @return array{rows: list<array<string,mixed>>, total: int}
     */
    public function paginate(int $perPage, int $offset, ?string $category, ?string $brand): array
    {
        [$where, $params] = $this->buildWhere($category, $brand);

        // Data query — limit/offset bound as integers.
        $sql = 'SELECT id, name, description, brand, category, price_without_vat, vat_rate
                FROM products' . $where . ' ORDER BY id LIMIT :limit OFFSET :offset';
        $stmt = $this->pdo->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value, PDO::PARAM_STR);
        }
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll();

        // Count query — same WHERE/params, no limit/offset.
        $countStmt = $this->pdo->prepare('SELECT COUNT(*) FROM products' . $where);
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        return ['rows' => $rows, 'total' => $total];
    }

    /**
     * Build a shared WHERE clause from the present filters.
     *
     * @return array{0: string, 1: array<string,string>}
     */
    private function buildWhere(?string $category, ?string $brand): array
    {
        $conditions = [];
        $params = [];

        if ($category !== null && $category !== '') {
            $conditions[] = 'category = :category';
            $params[':category'] = $category;
        }
        if ($brand !== null && $brand !== '') {
            $conditions[] = 'brand = :brand';
            $params[':brand'] = $brand;
        }

        $where = $conditions === [] ? '' : ' WHERE ' . implode(' AND ', $conditions);

        return [$where, $params];
    }
}
