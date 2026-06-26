<?php

declare(strict_types=1);

namespace App\TestProduct;

/*
 * Appends a short random suffix to a product name so repeated test-product
 * creations don't collide on the unique `name` constraint. The endpoint exists
 * to always produce a test product, and the suffix marks it clearly as one.
 */
trait UniqueTestName
{
    private function uniqueName(string $base): string
    {
        return $base . ' (test ' . bin2hex(random_bytes(3)) . ')';
    }
}
