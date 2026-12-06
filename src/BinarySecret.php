<?php

declare(strict_types=1);

namespace Lamansky\Hash;

use Lamansky\Hash\Exception\EmptyStringException;
use Lamansky\Hash\Exception\InvalidHexStringException;
use Lamansky\Hash\Exception\MismatchedStringLengthException;
use Lamansky\Hash\Exception\NonByteAlignedHexStringLengthException;
use Lamansky\Hash\Util\NonEmptyString;
use Override;
use ParagonIE\ConstantTime\Encoding;
use SensitiveParameter;
use Stringable;
use Throwable;

use function strlen;

/**
 * Represents a binary sequence (e.g., the result of a cryptographic hash function),
 * the comparison and conversion of which must be constant-time.
 */
class BinarySecret implements HasBinaryLength, Stringable
{
    /**
     * @param non-empty-string $byteString
     */
    final private function __construct(
        #[SensitiveParameter]
        public readonly string $byteString,
    ) {}

    /**
     * @throws EmptyStringException if the string is empty.
     */
    public static function fromByteString(#[SensitiveParameter] string $byteString): static
    {
        return new static(NonEmptyString::ensure($byteString));
    }

    /**
     * Creates a BinarySecret from a byte-aligned hexadecimal string
     * (i.e., a string with an even number of characters, each character a hexadecimal digit).
     *
     * @throws EmptyStringException if the string is empty.
     * @throws NonByteAlignedHexStringLengthException if the hexadecimal string has an odd number of characters.
     * @throws InvalidHexStringException if the string contains non-hexadecimal characters.
     */
    public static function fromByteAlignedHexString(#[SensitiveParameter] string $hexString): static
    {
        $hexString = NonEmptyString::ensure($hexString);

        if (strlen($hexString) % 2 !== 0) {
            throw new NonByteAlignedHexStringLengthException(strlen($hexString));
        }

        if (!ctype_xdigit($hexString)) {
            throw new InvalidHexStringException($hexString);
        }

        // By this point, we've already ruled out the two reasons why hex decoding could fail: odd length and non-hex characters.
        // So, in theory, the failure conditions below shouldn't ever be triggered.

        try {
            $byteString = NonEmptyString::ensure(Encoding::hexDecode($hexString));
        } catch (Throwable) {
            throw new InvalidHexStringException($hexString);
        }

        return new static($byteString);
    }

    /**
     * @var int[]
     */
    public array $byteArray {
        get => array_map('ord', str_split($this->byteString));
    }

    /**
     * @var non-empty-string
     */
    public string $hexString {
        // $this->byteString is typed `non-empty-string`, so the resulting hex string will also be non-empty.
        // @phpstan-ignore return.type
        get => Encoding::hexEncode($this->byteString);
    }

    /**
     * @var positive-int
     */
    public int $lengthInBytes {
        #[Override]
        get => strlen($this->byteString);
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

    #[Override]
    public function __toString(): string
    {
        return $this->byteString;
    }

    /**
     * Performs a constant-time equality check between this BinarySecret and another.
     */
    public function equals(#[SensitiveParameter] self $other): bool
    {
        return hash_equals($this->byteString, $other->byteString);
    }

    /**
     * Performs a constant-time equality check between this BinarySecret and a string.
     *
     * Returns false for invalid strings instead of throwing an exception.
     */
    public function equalsString(#[SensitiveParameter] string $other): bool
    {
        try {
            return FixedLengthBinarySecretFactory::asMeasuredInBytes($this->lengthInBytes)->createFromString($other)->equals($this);
        } catch (EmptyStringException|MismatchedStringLengthException|InvalidHexStringException) {
            return false;
        }
    }
}
