<?php

declare(strict_types=1);

namespace Lamansky\Hash\Exception;

use Doctrine\DBAL\Types\ConversionException;
use Doctrine\DBAL\Types\Exception\TypesException;
use Throwable;

use function sprintf;

/**
 * Thrown when a Database to Doctrine Type Conversion fails.
 */
final class ValueNotConvertibleToHashException extends ConversionException implements TypesException
{
    public static function new(
        string $toType,
        ?Throwable $previous = null,
    ): self {
        $message = sprintf(
            'Could not convert database value to Doctrine Type "%s".',
            $toType,
        );

        return new self($message, 0, $previous);
    }
}
