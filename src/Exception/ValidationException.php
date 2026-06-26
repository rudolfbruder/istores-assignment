<?php

declare(strict_types=1);

namespace App\Exception;

use RuntimeException;

/*
 * Thrown by ProductValidator when input fails. Carries a field => message map
 * so the controller can render a 422 listing every offending field at once
 * (Laravel's ValidationException + $errors bag, hand-rolled).
 */
final class ValidationException extends RuntimeException
{
    /** @param array<string,string> $errors */
    public function __construct(private readonly array $errors)
    {
        parent::__construct('Validation failed');
    }

    /** @return array<string,string> */
    public function getErrors(): array
    {
        return $this->errors;
    }
}
