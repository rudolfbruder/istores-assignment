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
     * Fetch a single product row by id, or null if it does not exist.
     *
     * @return array<string,mixed>|null
     */
    public function find(int $id): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, name, description, brand, category, price_without_vat, vat_rate
             FROM products WHERE id = :id'
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        return $row === false ? null : $row;
    }

    /**
     * Whether a product with this name exists, optionally excluding one id
     * (so a product can keep its own name on update).
     */
    public function nameExists(string $name, ?int $exceptId = null): bool
    {
        $sql = 'SELECT 1 FROM products WHERE name = :name';
        $params = [':name' => $name];
        if ($exceptId !== null) {
            $sql .= ' AND id <> :id';
            $params[':id'] = $exceptId;
        }
        $sql .= ' LIMIT 1';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchColumn() !== false;
    }

    /**
     * Insert a product and return its new id. Expects normalized camelCase keys
     * from the validator; maps them to snake_case columns here.
     *
     * @param array{name:string,description:?string,brand:string,category:string,priceWithoutVat:float,vatRate:float} $data
     */
    public function create(array $data): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO products (name, description, brand, category, price_without_vat, vat_rate)
             VALUES (:name, :description, :brand, :category, :price_without_vat, :vat_rate)'
        );
        $stmt->execute($this->columns($data));

        return (int) $this->pdo->lastInsertId();
    }

    /**
     * Full-replace an existing product. Returns whether a row matched the id.
     *
     * @param array{name:string,description:?string,brand:string,category:string,priceWithoutVat:float,vatRate:float} $data
     */
    public function update(int $id, array $data): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE products
             SET name = :name, description = :description, brand = :brand,
                 category = :category, price_without_vat = :price_without_vat, vat_rate = :vat_rate
             WHERE id = :id'
        );
        $stmt->execute($this->columns($data) + [':id' => $id]);

        return $stmt->rowCount() > 0;
    }

    /**
     * Delete a product. Returns whether a row was removed.
     */
    public function delete(int $id): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM products WHERE id = :id');
        $stmt->execute([':id' => $id]);

        return $stmt->rowCount() > 0;
    }

    /**
     * Map normalized camelCase data to the snake_case bound parameters shared by
     * INSERT and UPDATE.
     *
     * @param array<string,mixed> $data
     * @return array<string,mixed>
     */
    private function columns(array $data): array
    {
        return [
            ':name'              => $data['name'],
            ':description'       => $data['description'],
            ':brand'            => $data['brand'],
            ':category'         => $data['category'],
            ':price_without_vat' => $data['priceWithoutVat'],
            ':vat_rate'         => $data['vatRate'],
        ];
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
