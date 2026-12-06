<?php

declare(strict_types=1);

namespace Lamansky\Hash\Doctrine;

use Override;

class BinarySecret512BitType extends FixedLengthBinarySecretType
{
    #[Override]
    final protected static function getLengthInBytes(): int
    {
        return 64; // 512 / 8
    }
}
