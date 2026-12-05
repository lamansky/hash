<?php

declare(strict_types=1);

namespace Lamansky\Hash\Doctrine;

use Override;

class Hash384Type extends HashType
{
    #[Override]
    final protected static function getLengthInBytes(): int
    {
        return 48; // 384 / 8
    }
}
