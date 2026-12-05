<?php

declare(strict_types=1);

namespace Lamansky\Hash;

use Lamansky\Hash\Exception\InvalidHexStringException;
use Lamansky\Hash\Exception\MismatchedStringLengthException;
use Lamansky\Hash\Exception\NonByteAlignedHexStringLengthException;
use Override;
use SensitiveParameter;
use Stringable;
use Throwable;

use function strlen;

/**
 * Represents a byte string, typically the result of a cryptographic hash function.
 */
class Hash implements Stringable
{
    /**
     * @param non-empty-string $byteString
     */
    final private function __construct(
        #[SensitiveParameter]
        public readonly string $byteString,
    ) {}

    /**
     * @param non-empty-string $byteString
     */
    public static function fromByteString(#[SensitiveParameter] string $byteString): static
    {
        return new static($byteString);
    }

    /**
     * @param non-empty-string $hexString A byte-aligned hexadecimal string (i.e., a string with an even number of characters, each character a hexadecimal digit).
     * @throws NonByteAlignedHexStringLengthException if the hexadecimal string has an odd number of characters.
     * @throws InvalidHexStringException if the string contains non-hexadecimal characters.
     */
    public static function fromByteAlignedHexString(#[SensitiveParameter] string $hexString): static
    {
        if (strlen($hexString) % 2 !== 0) {
            throw new NonByteAlignedHexStringLengthException(strlen($hexString));
        }

        if (!ctype_xdigit($hexString)) {
            throw new InvalidHexStringException($hexString);
        }

        // By this point, we've already ruled out the two reasons why hex2bin could fail: odd length and non-hex characters.
        // So, in theory, the failure conditions below shouldn't ever be triggered.

        try {
            // As of PHP 8.6, hex2bin issues an E_WARNING and returns false if the conversion fails.
            // However, it is plausible that a future PHP version might throw a ValueError instead.
            // For function documentation, see https://www.php.net/manual/en/function.hex2bin.php

            $byteString = @hex2bin($hexString);
        } catch (Throwable) {
            throw new InvalidHexStringException($hexString);
        }

        if ($byteString === false || $byteString === '') {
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
        get => bin2hex($this->byteString);
    }

    /**
     * @var positive-int
     */
    public int $lengthInBytes {
        get => strlen($this->byteString);
    }

    /**
     * @var positive-int
     */
    public int $lengthInHexDigits {
        get => $this->lengthInBytes * 2;
    }

    /**
     * @var positive-int
     */
    public int $lengthInBits {
        get => $this->lengthInBytes * 8;
    }

    #[Override]
    public function __toString(): string
    {
        return $this->byteString;
    }

    /**
     * Performs a constant-time equality check between this Hash and another.
     */
    public function equals(#[SensitiveParameter] self $other): bool
    {
        return hash_equals($this->byteString, $other->byteString);
    }

    /**
     * Performs a constant-time equality check between this Hash and a string.
     *
     * Returns false for invalid strings instead of throwing an exception.
     *
     * @param non-empty-string $other
     */
    public function equalsString(#[SensitiveParameter] string $other): bool
    {
        try {
            return FixedLengthHashFactory::asMeasuredInBytes($this->lengthInBytes)->createFromString($other)->equals($this);
        } catch (MismatchedStringLengthException|InvalidHexStringException) {
            return false;
        }
    }
}
