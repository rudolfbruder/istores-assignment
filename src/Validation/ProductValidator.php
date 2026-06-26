<?php

declare(strict_types=1);

namespace App\Validation;

use App\Exception\ValidationException;

/*
 * Hand-rolled validation for product create/update. No framework form-request
 * here, so the rules are explicit. Collects every field error before throwing
 * so the client sees all problems at once, and returns a normalized array
 * (trimmed strings, float-cast numbers) so the service/repository get clean,
 * typed data.
 *
 * Uniqueness of `name` is intentionally NOT checked here — it needs the
 * database, so the service owns it (pre-check + DB constraint backstop).
 */
final class ProductValidator
{
    /**
     * @param array<string,mixed> $input
     * @return array{name:string,description:?string,brand:string,category:string,priceWithoutVat:float,vatRate:float}
     */
    public function validate(array $input): array
    {
        $errors = [];

        $name = $this->requireString($input, 'name', $errors);
        $brand = $this->requireString($input, 'brand', $errors);
        $category = $this->requireString($input, 'category', $errors);
        $priceWithoutVat = $this->requireNonNegativeNumber($input, 'priceWithoutVat', $errors);
        $vatRate = $this->requireNonNegativeNumber($input, 'vatRate', $errors);

        // description: optional; must be a string when present (null clears it).
        $description = null;
        if (array_key_exists('description', $input) && $input['description'] !== null) {
            if (is_string($input['description'])) {
                $description = trim($input['description']);
            } else {
                $errors['description'] = 'description must be a string';
            }
        }

        if ($errors !== []) {
            throw new ValidationException($errors);
        }

        return [
            'name'            => $name,
            'description'     => $description,
            'brand'           => $brand,
            'category'        => $category,
            'priceWithoutVat' => $priceWithoutVat,
            'vatRate'         => $vatRate,
        ];
    }

    /** @param array<string,mixed> $input @param array<string,string> $errors */
    private function requireString(array $input, string $key, array &$errors): string
    {
        $value = $input[$key] ?? null;
        if (!is_string($value) || trim($value) === '') {
            $errors[$key] = "{$key} is required";

            return '';
        }

        return trim($value);
    }

    /** @param array<string,mixed> $input @param array<string,string> $errors */
    private function requireNonNegativeNumber(array $input, string $key, array &$errors): float
    {
        $value = $input[$key] ?? null;
        // Accept JSON numbers and numeric strings; reject everything else.
        if (!is_int($value) && !is_float($value) && !(is_string($value) && is_numeric($value))) {
            $errors[$key] = "{$key} must be a number";

            return 0.0;
        }

        $number = (float) $value;
        if ($number < 0) {
            $errors[$key] = "{$key} must not be negative";

            return 0.0;
        }

        return $number;
    }
}
