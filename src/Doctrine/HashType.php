<?php

declare(strict_types=1);

namespace Lamansky\Hash\Doctrine;

use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\Exception\InvalidType;
use Doctrine\DBAL\Types\Exception\ValueNotConvertible;
use Doctrine\DBAL\Types\Type;
use Lamansky\Hash\FixedLengthHashFactory;
use Lamansky\Hash\Hash;
use Override;
use Throwable;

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
     * @throws ValueNotConvertible if the string cannot be converted.
     */
    protected function convertStringToHashElseThrow(string $value): Hash
    {
        try {
            return $this->getFixedLengthHashFactory()->createFromString($value);
        } catch (Throwable $e) {
            $this->throwValueNotConvertible($value, $e);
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
     * @throws InvalidType if the database value needing conversion isn't a string.
     * @throws ValueNotConvertible if the database value is a string but cannot be converted to a Hash object.
     */
    #[Override]
    public function convertToPHPValue(mixed $value, AbstractPlatform $platform): ?Hash
    {
        if ($value instanceof Hash || $value === null) {
            return $value;
        }

        if (is_string($value) && strlen($value)) {
            return $this->convertStringToHashElseThrow($value);
        }

        $this->throwInvalidType($value);
    }

    /**
     * @throws ValueNotConvertible if the value cannot be converted to a Hash object.
     */
    #[Override]
    public function convertToDatabaseValue(mixed $value, AbstractPlatform $platform): ?string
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

    /**
     * @throws InvalidType
     */
    private function throwInvalidType(mixed $value): never
    {
        throw InvalidType::new($value, static::getName(), ['null', 'string', Hash::class]);
    }

    /**
     * @throws ValueNotConvertible
     */
    private function throwValueNotConvertible(mixed $value, Throwable $previous): never
    {
        throw ValueNotConvertible::new($value, static::getName(), null, $previous);
    }
}
