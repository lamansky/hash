<?php

declare(strict_types=1);

namespace Lamansky\Hash\Exception;

/**
 * Thrown when the specified hash algorithm is not supported by the PHP installation.
 */
class UnsupportedHashAlgorithmException extends InvalidStringArgumentException
{
    public function __construct(string $invalidValue)
    {
        parent::__construct(
            'The PHP installation doesn\'t support the specified hash algorithm.',
            $invalidValue,
        );
    }
}
