<?php

declare(strict_types=1);

namespace Lamansky\Hash\Exception;

use InvalidArgumentException;

/**
 * Thrown when a string argument is invalid for the context in which it is used.
 *
 * Stores the invalid string value as a property so that it can be sanitized and included if the exception is being prepared for output.
 */
abstract class InvalidStringArgumentException extends InvalidArgumentException implements HashException
{
    public function __construct(string $message, public readonly string $invalidValue)
    {
        parent::__construct($message);
    }
}
