<?php

declare(strict_types=1);

namespace Lamansky\Hash\Exception;

use InvalidArgumentException;

use function sprintf;

/**
 * Thrown when a hexadecimal string has a length that is not divisible by 2.
 */
class NonByteAlignedHexStringLengthException extends InvalidArgumentException implements HashException
{
    public function __construct(public readonly int $invalidValue)
    {
        parent::__construct(
            sprintf(
                'A hexadecimal string must have an even number of characters (a length divisible by 2) to be converted to a binary sequence.'
                    . ' The provided string had %d characters.',
                $invalidValue,
            ),
        );
    }
}
