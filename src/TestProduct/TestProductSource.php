<?php

declare(strict_types=1);

namespace App\TestProduct;

/*
 * A source of product attributes for the "create test product" endpoint.
 * Implementations return our camelCase attribute shape ready to hand to
 * ProductService::create. Keeping this an interface lets the controller stay
 * ignorant of how each source (local file, remote API, ...) produces data.
 */
interface TestProductSource
{
    /**
     * @return array{name:string,description:?string,brand:string,category:string,priceWithoutVat:float|int|string,vatRate:float|int|string}
     */
    public function fetch(): array;
}
