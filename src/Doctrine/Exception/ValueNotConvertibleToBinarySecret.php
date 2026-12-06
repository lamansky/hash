<?php

declare(strict_types=1);

namespace Lamansky\Hash\Doctrine\Exception;

use Doctrine\DBAL\Types\ConversionException;
use Doctrine\DBAL\Types\Exception\TypesException;
use Lamansky\Hash\Exception\HashException;
use Throwable;

use function sprintf;

/**
 * Thrown when failing to convert a database value to a BinarySecret.
 */
final class ValueNotConvertibleToBinarySecret extends ConversionException implements HashException, TypesException
{
    public static function new(
        int $lengthInBytes,
        ?Throwable $previous = null,
    ): self {
        $message = sprintf(
            'Could not convert database value to a BinarySecret of %d bits.',
            $lengthInBytes * 8,
        );

        return new self($message, 0, $previous);
    }
}
