<?php

declare(strict_types=1);

namespace App\Exception;

use RuntimeException;

/*
 * Thrown when a create/update would collide with an existing product `name`.
 * Mapped to HTTP 409 Conflict by the controller.
 */
final class DuplicateNameException extends RuntimeException
{
}
