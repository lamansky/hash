<?php

declare(strict_types=1);

namespace Lamansky\Hash;

use Lamansky\Hash\Exception\UnsupportedHashAlgorithmException;
use SensitiveParameter;

use function in_array;

class HashAlgorithm
{
    /**
     * @param non-empty-string $identifier Any one of the algorithms listed at http://php.net/manual/en/function.hash-algos.php
     * @throws UnsupportedHashAlgorithmException if the specified algorithm is not supported by the PHP installation.
     */
    public function __construct(
        protected readonly string $identifier,
    ) {
        if (!static::isIdentifierValid($identifier)) {
            throw new UnsupportedHashAlgorithmException($identifier);
        }
    }

    public static function isIdentifierValid(string $identifier): bool
    {
        return in_array($identifier, hash_algos());
    }

    public static function sha256(): self
    {
        // We can safely assume that PHP won't drop support for sha256.
        // @phpstan-ignore missingType.checkedException (UnsupportedHashAlgorithmException)
        return new self('sha256');
    }

    public static function sha384(): self
    {
        // We can safely assume that PHP won't drop support for sha384.
        // @phpstan-ignore missingType.checkedException (UnsupportedHashAlgorithmException)
        return new self('sha384');
    }

    public static function sha512(): self
    {
        // We can safely assume that PHP won't drop support for sha512.
        // @phpstan-ignore missingType.checkedException (UnsupportedHashAlgorithmException)
        return new self('sha512');
    }

    public function equals(self $other): bool
    {
        return $this->identifier === $other->identifier;
    }

    public function hash(#[SensitiveParameter] string $data): Hash
    {
        // We can reasonably assume that all hash algorithms, even future ones,
        // will produce a non-empty output for any input, even empty input.
        // Therefore, we can assume the output of hash() will never be empty,
        // and that EmptyStringException will never be thrown.
        // @phpstan-ignore missingType.checkedException (EmptyStringException)
        return Hash::fromByteString(
            // hash() throws ValueError if the algorithm is unknown,
            // but we have already validated the identifier in the constructor.
            hash($this->identifier, $data, binary: true),
            $this,
        );
    }
}
