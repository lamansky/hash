<?php

declare(strict_types=1);

namespace Lamansky\Hash\Exception;

use InvalidArgumentException;

use function sprintf;

/**
 * Thrown when a bit length is not divisible by 8.
 */
class NonByteAlignedBitLengthException extends InvalidArgumentException implements HashException
{
    public function __construct(public readonly int $invalidValue)
    {
        parent::__construct(sprintf('The bit length must be divisible by 8. The provided value was %d.', $invalidValue));
    }
}
