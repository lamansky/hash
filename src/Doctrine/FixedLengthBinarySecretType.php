<?php

declare(strict_types=1);

namespace Lamansky\Hash\Doctrine;

use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\ConversionException;
use Doctrine\DBAL\Types\Exception\InvalidType;
use Doctrine\DBAL\Types\Type;
use Lamansky\Hash\BinarySecret;
use Lamansky\Hash\Doctrine\Exception\ValueNotConvertibleToBinarySecret;
use Lamansky\Hash\FixedLengthBinarySecretFactory;
use Override;
use SensitiveParameter;
use Throwable;

use function is_string;
use function strlen;
use function sprintf;

/**
 * Allows Doctrine ORM to store `BinarySecret` objects in the database and retrieve them.
 *
 * The class needs to be extended with information on how long the binary sequence is.
 * You can use the built-in `Binary256BitType` or `Binary512BitType` or create your own.
 */
abstract class FixedLengthBinarySecretType extends Type
{
    /**
     * @return positive-int
     */
    abstract protected static function getLengthInBytes(): int;

    private ?FixedLengthBinarySecretFactory $fixedLengthBinarySecretFactory = null;

    protected function getFixedLengthBinarySecretFactory(): FixedLengthBinarySecretFactory
    {
        return $this->fixedLengthBinarySecretFactory ??= FixedLengthBinarySecretFactory::asMeasuredInBytes(static::getLengthInBytes());
    }

    /**
     * @param non-empty-string $value
     * @throws ValueNotConvertibleToBinarySecret if the string cannot be converted.
     */
    protected function convertStringToBinarySecretElseThrow(#[SensitiveParameter] string $value): BinarySecret
    {
        try {
            return $this->getFixedLengthBinarySecretFactory()->createFromString($value);
        } catch (Throwable $e) {
            throw ValueNotConvertibleToBinarySecret::new($this->getLengthInBytes(), $e);
        }
    }

    #[Override]
    public function getSQLDeclaration(array $fieldDeclaration, AbstractPlatform $platform): string
    {
        $fieldDeclaration['length'] = static::getLengthInBytes();
        $fieldDeclaration['fixed'] = true;
        return $platform->getBinaryTypeDeclarationSQL($fieldDeclaration);
    }

    /**
     * @throws ConversionException if the database value cannot be converted to a BinarySecret object.
     */
    #[Override]
    public function convertToPHPValue(#[SensitiveParameter] mixed $value, AbstractPlatform $platform): ?BinarySecret
    {
        if ($value instanceof BinarySecret || $value === null) {
            return $value;
        }

        if (is_string($value) && strlen($value)) {
            return $this->convertStringToBinarySecretElseThrow($value);
        }

        throw InvalidType::new($value, static::getName(), ['null', 'string', BinarySecret::class]);
    }

    /**
     * @throws ConversionException if the value cannot be converted to a byte string.
     */
    #[Override]
    public function convertToDatabaseValue(#[SensitiveParameter] mixed $value, AbstractPlatform $platform): ?string
    {
        if ($value instanceof BinarySecret) {
            return $value->byteString;
        }

        if (is_string($value) && strlen($value)) {
            return $this->convertStringToBinarySecretElseThrow($value)->byteString;
        }

        return null;
    }

    public static function getNamePattern(): string
    {
        return 'binary_secret_%dbit';
    }

    public static function getName(): string
    {
        $lengthInBits = static::getLengthInBytes() * 8;
        return sprintf(static::getNamePattern(), $lengthInBits);
    }

    /**
     * Since we're reusing the binary SQL type, we need a SQL comment so
     * Doctrine can distinguish a `binary_secret_###bit` type from the `binary` type.
     *
     * @param AbstractPlatform $platform
     * @return true
     */
    public function requiresSQLCommentHint(AbstractPlatform $platform)
    {
        return true;
    }
}
