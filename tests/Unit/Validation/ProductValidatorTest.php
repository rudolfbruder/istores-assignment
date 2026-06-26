<?php

declare(strict_types=1);

namespace Tests\Unit\Validation;

use App\Exception\ValidationException;
use App\Validation\ProductValidator;
use PHPUnit\Framework\TestCase;

final class ProductValidatorTest extends TestCase
{
    private ProductValidator $validator;

    protected function setUp(): void
    {
        $this->validator = new ProductValidator();
    }

    public function testValidInputIsNormalized(): void
    {
        $result = $this->validator->validate([
            'name'            => '  Widget  ',
            'description'     => '  desc  ',
            'brand'           => 'Acme',
            'category'        => 'tools',
            'priceWithoutVat' => '100.5',
            'vatRate'         => 20,
        ]);

        self::assertSame('Widget', $result['name']);          // trimmed
        self::assertSame('desc', $result['description']);     // trimmed
        self::assertSame(100.5, $result['priceWithoutVat']);  // cast to float
        self::assertSame(20.0, $result['vatRate']);
    }

    public function testDescriptionIsOptionalAndDefaultsToNull(): void
    {
        $result = $this->validator->validate([
            'name'            => 'Widget',
            'brand'           => 'Acme',
            'category'        => 'tools',
            'priceWithoutVat' => 1,
            'vatRate'         => 1,
        ]);

        self::assertNull($result['description']);
    }

    /** @param array<string,mixed> $input */
    #[\PHPUnit\Framework\Attributes\DataProvider('invalidCases')]
    public function testInvalidInputThrowsWithFieldError(array $input, string $field): void
    {
        try {
            $this->validator->validate($input);
            self::fail('Expected ValidationException');
        } catch (ValidationException $e) {
            self::assertArrayHasKey($field, $e->getErrors());
        }
    }

    /** @return array<string, array{0: array<string,mixed>, 1: string}> */
    public static function invalidCases(): array
    {
        $base = ['name' => 'N', 'brand' => 'B', 'category' => 'C', 'priceWithoutVat' => 1, 'vatRate' => 1];

        return [
            'missing name'        => [array_diff_key($base, ['name' => 0]), 'name'],
            'blank name'          => [['name' => '   '] + $base, 'name'],
            'missing brand'       => [array_diff_key($base, ['brand' => 0]), 'brand'],
            'missing category'    => [array_diff_key($base, ['category' => 0]), 'category'],
            'non-numeric price'   => [['priceWithoutVat' => 'abc'] + $base, 'priceWithoutVat'],
            'negative price'      => [['priceWithoutVat' => -1] + $base, 'priceWithoutVat'],
            'negative vat'        => [['vatRate' => -5] + $base, 'vatRate'],
            'non-string desc'     => [['description' => 123] + $base, 'description'],
        ];
    }

    public function testCollectsAllErrorsAtOnce(): void
    {
        try {
            $this->validator->validate(['priceWithoutVat' => 'x', 'vatRate' => -1]);
            self::fail('Expected ValidationException');
        } catch (ValidationException $e) {
            $errors = $e->getErrors();
            self::assertArrayHasKey('name', $errors);
            self::assertArrayHasKey('brand', $errors);
            self::assertArrayHasKey('category', $errors);
            self::assertArrayHasKey('priceWithoutVat', $errors);
            self::assertArrayHasKey('vatRate', $errors);
        }
    }
}
