<?php

declare(strict_types=1);

namespace Lamansky\Hash;

interface HasBinaryLength
{
    public int $lengthInBytes { get; }
    public int $lengthInHexDigits { get; }
    public int $lengthInBits { get; }
}
