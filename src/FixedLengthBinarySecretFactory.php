<?php

declare(strict_types=1);

namespace Lamansky\Hash;

use Lamansky\Hash\Exception\EmptyStringException;
use Lamansky\Hash\Exception\InvalidHexStringException;
use Lamansky\Hash\Exception\MismatchedStringLengthException;
use Lamansky\Hash\Exception\NonByteAlignedBitLengthException;
use Override;
use Random\RandomException;
use SensitiveParameter;

use function strlen;

class FixedLengthBinarySecretFactory implements HasBinaryLength
{
    /**
     * @return class-string<BinarySecret>
     */
    public static function getClass(): string
    {
        return BinarySecret::class;
    }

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

    public static function of256Bits(): static
    {
        return self::asMeasuredInBytes(32);
    }

    public static function of384Bits(): static
    {
        return self::asMeasuredInBytes(48);
    }

    public static function of512Bits(): static
    {
        return self::asMeasuredInBytes(64);
    }

    /**
     * @var positive-int
     */
    public int $lengthInHexDigits {
        #[Override]
        get => $this->lengthInBytes * 2;
    }

    /**
     * @var positive-int
     */
    public int $lengthInBits {
        #[Override]
        get => $this->lengthInBytes * 8;
    }

    /**
     * @param string $string
     * @throws EmptyStringException if the string is empty.
     * @throws MismatchedStringLengthException if the string's length doesn't correspond to the fixed length producible by the factory.
     */
    public function createFromByteString(#[SensitiveParameter] string $string): BinarySecret
    {
        return match (strlen($string)) {
            0 => throw new EmptyStringException(),
            $this->lengthInBytes => static::getClass()::fromByteString($string),
            default => throw new MismatchedStringLengthException($this->lengthInBytes, strlen($string)),
        };
    }

    /**
     * @param string $string
     * @throws EmptyStringException
     *     if the string is empty.
     * @throws MismatchedStringLengthException
     *     if the string's length doesn't correspond to the fixed length producible by the factory.
     * @throws InvalidHexStringException
     *     if the string is the correct length for a hexadecimal representation but contains non-hexadecimal characters.
     */
    // @phpstan-ignore missingType.checkedException (NonByteAlignedHexStringLengthException)
    public function createFromByteAlignedHexString(#[SensitiveParameter] string $string): BinarySecret
    {
        return match (strlen($string)) {
            0 => throw new EmptyStringException(),

            // It's impossible for NonByteAlignedHexStringLengthException to be thrown since the length is guaranteed to be divisible by 2.
            // @phpstan-ignore missingType.checkedException (NonByteAlignedHexStringLengthException)
            $this->lengthInBytes * 2 => static::getClass()::fromByteAlignedHexString($string),

            default => throw new MismatchedStringLengthException($this->lengthInBytes, strlen($string)),
        };
    }

    /**
     * @param string $string
     * @throws EmptyStringException
     *     if the string is empty.
     * @throws MismatchedStringLengthException
     *     if the string's length excludes it from all possible conversion paths for producing a binary sequence of the configured length.
     * @throws InvalidHexStringException
     *     if the string is the correct length for a hexadecimal representation but contains non-hexadecimal characters.
     */
    public function createFromString(#[SensitiveParameter] string $string): BinarySecret
    {
        return match (strlen($string)) {
            $this->lengthInBytes * 2 => static::createFromByteAlignedHexString($string),
            default => static::createFromByteString($string),
        };
    }

    /**
     * @throws RandomException if secure randomness isn't available at runtime.
     */
    // @phpstan-ignore missingType.checkedException (NonByteAlignedHexStringLengthException)
    public function createRandom(): BinarySecret
    {
        $randomByteString = random_bytes($this->lengthInBytes);

        // Assuming @param types are enforced, EmptyStringException isn't possible here,
        // because $this->lengthInBytes is typed as positive-int and therefore cannot be zero.
        // @phpstan-ignore missingType.checkedException (EmptyStringException)
        return static::getClass()::fromByteString($randomByteString);
    }
}
