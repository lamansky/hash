<?php

declare(strict_types=1);

namespace Lamansky\Hash;

use Override;

/**
 * @deprecated in favor of FixedLengthBinarySecretFactory
 */
class FixedLengthHashFactory extends FixedLengthBinarySecretFactory
{
    /**
     * @return class-string<Hash>
     */
    #[Override]
    public static function getClass(): string
    {
        return Hash::class;
    }
}
