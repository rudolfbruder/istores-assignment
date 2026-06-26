<?php

declare(strict_types=1);

namespace App\TestProduct;

use InvalidArgumentException;

/*
 * Maps the `source` query value to a concrete TestProductSource. Adding a new
 * source is a one-line registration here. An unknown value throws, which the
 * controller maps to a 400.
 */
final class TestProductSourceResolver
{
    public function __construct(
        private readonly LocalTestProductSource $local,
        private readonly DummyJsonTestProductSource $dummyJson,
    ) {
    }

    public function resolve(string $source): TestProductSource
    {
        return match ($source) {
            'local'     => $this->local,
            'dummyjson' => $this->dummyJson,
            default     => throw new InvalidArgumentException("Unknown source '{$source}'"),
        };
    }
}
