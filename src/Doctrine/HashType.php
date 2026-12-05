<?php

declare(strict_types=1);

namespace Lamansky\Hash\Doctrine;

use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\ConversionException;
use Doctrine\DBAL\Types\Exception\InvalidType;
use Doctrine\DBAL\Types\Type;
use Lamansky\Hash\Exception\ValueNotConvertibleToHashException;
use Lamansky\Hash\FixedLengthHashFactory;
use Lamansky\Hash\Hash;
use Override;
use Throwable;
use SensitiveParameter;

use function is_string;
use function strlen;

/**
 * Allows Doctrine ORM to store `Hash` objects in the database and retrieve them.
 *
 * The class needs to be extended with information on how long the hash is.
 * You can use the built-in `Hash256Type`, `Hash384Type`, or `Hash512Type`,
 * or create your own.
 */
abstract class HashType extends Type
{
    /**
     * @return positive-int
     */
    abstract protected static function getLengthInBytes(): int;

    private ?FixedLengthHashFactory $fixedLengthHashFactory = null;

    protected function getFixedLengthHashFactory(): FixedLengthHashFactory
    {
        return $this->fixedLengthHashFactory ??= FixedLengthHashFactory::asMeasuredInBytes(static::getLengthInBytes());
    }

    /**
     * @param non-empty-string $value
     * @throws ValueNotConvertibleToHashException if the string cannot be converted.
     */
    protected function convertStringToHashElseThrow(#[SensitiveParameter] string $value): Hash
    {
        try {
            return $this->getFixedLengthHashFactory()->createFromString($value);
        } catch (Throwable $e) {
            throw ValueNotConvertibleToHashException::new(static::getName(), $e);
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
     * @throws ConversionException if the database value cannot be converted to a Hash object.
     */
    #[Override]
    public function convertToPHPValue(#[SensitiveParameter] mixed $value, AbstractPlatform $platform): ?Hash
    {
        if ($value instanceof Hash || $value === null) {
            return $value;
        }

        if (is_string($value) && strlen($value)) {
            return $this->convertStringToHashElseThrow($value);
        }

        throw InvalidType::new($value, static::getName(), ['null', 'string', Hash::class]);
    }

    /**
     * @throws ConversionException if the value cannot be converted to a byte string.
     */
    #[Override]
    public function convertToDatabaseValue(#[SensitiveParameter] mixed $value, AbstractPlatform $platform): ?string
    {
        if ($value instanceof Hash) {
            return $value->byteString;
        }

        if (is_string($value) && strlen($value)) {
            return $this->convertStringToHashElseThrow($value)->byteString;
        }

        return null;
    }

    public static function getName(): string
    {
        $lengthInBits = static::getLengthInBytes() * 8;
        return 'hash' . (string) $lengthInBits;
    }

    /**
     * Since we're reusing the binary SQL type, we need a SQL comment so
     * Doctrine can distinguish the `hash256` type from the `binary` type.
     *
     * @param AbstractPlatform $platform
     * @return true
     */
    public function requiresSQLCommentHint(AbstractPlatform $platform)
    {
        return true;
    }
}
