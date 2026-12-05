<?php

declare(strict_types=1);

namespace Lamansky\Hash\Util;

use Lamansky\Hash\Exception\EmptyStringException;

final class NonEmptyString
{
    private function __construct() {}

    /**
     * @throws EmptyStringException
     * @return non-empty-string
     */
    public static function ensure(string $value): string
    {
        if ($value === '') {
            throw new EmptyStringException();
        }

        return $value;
    }
}
