<?php

declare(strict_types=1);

namespace Lamansky\Hash\Exception;

use InvalidArgumentException;

/**
 * Thrown when a string argument is empty.
 */
class EmptyStringException extends InvalidArgumentException implements HashException
{
    public function __construct()
    {
        parent::__construct('The provided string is empty.');
    }
}
