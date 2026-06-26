<?php

declare(strict_types=1);

namespace App\Exception;

use RuntimeException;

/*
 * Thrown when an update/delete targets an id that does not exist.
 * Mapped to HTTP 404 Not Found by the controller.
 */
final class ProductNotFoundException extends RuntimeException
{
}
