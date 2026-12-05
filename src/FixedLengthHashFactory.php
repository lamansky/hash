<?php

declare(strict_types=1);

namespace Lamansky\Hash;

use Lamansky\Hash\Exception\InvalidHexStringException;
use Lamansky\Hash\Exception\MismatchedStringLengthException;
use Lamansky\Hash\Exception\NonByteAlignedBitLengthException;
use SensitiveParameter;

use function strlen;

class FixedLengthHashFactory
{
    /**
     * @param positive-int $lengthInBytes
     */
    final private function __construct(
        public readonly int $lengthInBytes,
    ) {}

    /**
     * @param positive-int $bytes
     */
    public static function asMeasuredInBytes(int $bytes): static
    {
        return new static($bytes);
    }

    /**
     * @param positive-int $bits
     * @throws NonByteAlignedBitLengthException if the bit length is not divisible by 8.
     */
    public static function asMeasuredInBits(int $bits): static
    {
        if ($bits % 8 !== 0) {
            throw new NonByteAlignedBitLengthException($bits);
        }

        return new static($bits / 8);
    }

    /**
     * @param non-empty-string $string
     * @throws MismatchedStringLengthException if the string's length excludes it from all possible conversion paths for producing a hash of the configured length.
     * @throws InvalidHexStringException if the string is the correct length for a hexadecimal representation but contains non-hexadecimal characters.
     */
    public function createFromString(#[SensitiveParameter] string $string): Hash
    {
        return match (strlen($string)) {
            $this->lengthInBytes => Hash::fromByteString($string),

            // It's impossible for NonByteAlignedHexStringLengthException to be thrown since the length is guaranteed to be divisible by 2.
            // @phpstan-ignore missingType.checkedException
            $this->lengthInBytes * 2 => Hash::fromByteAlignedHexString($string),

            default => throw new MismatchedStringLengthException($this->lengthInBytes, strlen($string)),
        };
    }

    /**
     * @throws \Random\RandomException if secure randomness isn't available at runtime.
     */
    public function createRandom(): Hash
    {
        return Hash::fromByteString(random_bytes($this->lengthInBytes));
    }
}
