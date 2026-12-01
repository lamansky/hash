<?php

declare(strict_types=1);

namespace Lamansky\Hash\Exception;

/**
 * Thrown when a hexadecimal string argument contains at least one character that isn't a valid hexadecimal digit.
 */
class InvalidHexStringException extends InvalidStringArgumentException
{
    public function __construct(string $invalidValue)
    {
        parent::__construct(
            'The provided string contains at least one character that isn\'t a valid hexadecimal digit.',
            $invalidValue,
        );
    }
}
