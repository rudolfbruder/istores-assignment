<?php

declare(strict_types=1);

namespace App\Service;

use App\Exception\DuplicateNameException;
use App\Exception\ProductNotFoundException;
use App\Repository\ProductRepository;
use App\Validation\ProductValidator;
use PDOException;

/*
 * Orchestrates product writes: validate -> enforce unique name -> persist.
 * Keeps the controller thin (parse/respond only) and the repository dumb
 * (parameterized SQL only). Throws domain exceptions the controller maps to
 * HTTP status codes.
 */
final class ProductService
{
    // SQLSTATE for an integrity-constraint violation (unique index hit).
    private const SQLSTATE_INTEGRITY_VIOLATION = '23000';

    public function __construct(
        private readonly ProductRepository $products,
        private readonly ProductValidator $validator,
    ) {
    }

    /**
     * @param array<string,mixed> $input
     * @return array<string,mixed> the created product row
     */
    public function create(array $input): array
    {
        $data = $this->validator->validate($input);

        // Clean common-case error...
        if ($this->products->nameExists($data['name'])) {
            throw new DuplicateNameException('A product with this name already exists');
        }

        // ...with the DB unique constraint as the race-safe backstop.
        try {
            $id = $this->products->create($data);
        } catch (PDOException $e) {
            throw $this->translateDuplicate($e);
        }

        /** @var array<string,mixed> $row find() cannot be null right after insert */
        $row = $this->products->find($id);

        return $row;
    }

    /**
     * @param array<string,mixed> $input
     * @return array<string,mixed> the updated product row
     */
    public function update(int $id, array $input): array
    {
        if ($this->products->find($id) === null) {
            throw new ProductNotFoundException("Product {$id} not found");
        }

        $data = $this->validator->validate($input);

        if ($this->products->nameExists($data['name'], $id)) {
            throw new DuplicateNameException('A product with this name already exists');
        }

        try {
            $this->products->update($id, $data);
        } catch (PDOException $e) {
            throw $this->translateDuplicate($e);
        }

        /** @var array<string,mixed> $row exists — checked above */
        $row = $this->products->find($id);

        return $row;
    }

    public function delete(int $id): void
    {
        if (!$this->products->delete($id)) {
            throw new ProductNotFoundException("Product {$id} not found");
        }
    }

    /**
     * Translate a unique-constraint PDO error into a domain DuplicateNameException;
     * re-throw anything else untouched.
     */
    private function translateDuplicate(PDOException $e): DuplicateNameException
    {
        if ($e->getCode() === self::SQLSTATE_INTEGRITY_VIOLATION) {
            return new DuplicateNameException('A product with this name already exists');
        }

        throw $e;
    }
}
