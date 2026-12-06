<?php

declare(strict_types=1);

namespace Lamansky\Hash;

use Lamansky\Hash\Exception\EmptyStringException;
use Lamansky\Hash\Exception\InvalidHexStringException;
use Lamansky\Hash\Exception\NonByteAlignedHexStringLengthException;
use Override;
use SensitiveParameter;

/**
 * Represents the digest (i.e., output) of a cryptographic hash function.
 */
class Hash extends BinarySecret
{
    /**
     * The hash algorithm used to produce this digest, if known.
     */
    public private(set) ?HashAlgorithm $algorithm = null;

    /**
     * @throws EmptyStringException if the string is empty.
     */
    #[Override]
    public static function fromByteString(#[SensitiveParameter] string $byteString, ?HashAlgorithm $algorithm = null): static
    {
        $hash = parent::fromByteString($byteString);
        $hash->algorithm = $algorithm;
        return $hash;
    }

    /**
     * Creates a Hash from a byte-aligned hexadecimal string
     * (i.e., a string with an even number of characters, each character a hexadecimal digit).
     *
     * @throws EmptyStringException if the string is empty.
     * @throws NonByteAlignedHexStringLengthException if the hexadecimal string has an odd number of characters.
     * @throws InvalidHexStringException if the string contains non-hexadecimal characters.
     */
    #[Override]
    public static function fromByteAlignedHexString(#[SensitiveParameter] string $hexString, ?HashAlgorithm $algorithm = null): static
    {
        $hash = parent::fromByteAlignedHexString($hexString);
        $hash->algorithm = $algorithm;
        return $hash;
    }
}
