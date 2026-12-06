<?php

declare(strict_types=1);

namespace Lamansky\Hash\Exception;

use InvalidArgumentException;

use function sprintf;

/**
 * Thrown when a string's length excludes it from all possible conversion paths for producing a binary sequence of the configured length.
 */
class MismatchedStringLengthException extends InvalidArgumentException implements HashException
{
    public function __construct(int $lengthInBytes, public readonly int $invalidValue)
    {
        parent::__construct(
            sprintf(
                'The factory is configured to produce a %1$d-byte binary sequence.'
                    . ' Therefore, the string length must be %1$d (if a byte string) or %2$d (if hexadecimal).'
                    . ' A string of length %3$d was provided.',
                $lengthInBytes,
                $lengthInBytes * 2,
                $invalidValue,
            ),
        );
    }
}
