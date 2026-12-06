<?php

declare(strict_types=1);

namespace Lamansky\Hash\Doctrine;

use Override;

class BinarySecret256BitType extends FixedLengthBinarySecretType
{
    #[Override]
    final protected static function getLengthInBytes(): int
    {
        return 32; // 256 / 8
    }
}
