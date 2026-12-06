<?php

declare(strict_types=1);

namespace Lamansky\Hash\Doctrine;

use Lamansky\Hash\FixedLengthHashFactory;
use Override;

/**
 * Allows Doctrine ORM to store `Hash` objects in the database and retrieve them.
 *
 * The class needs to be extended with information on how long the hash is.
 * You can use the built-in `Hash256Type`, `Hash384Type`, or `Hash512Type`,
 * or create your own.
 */
abstract class HashType extends FixedLengthBinarySecretType
{
    private ?FixedLengthHashFactory $fixedLengthHashFactory = null;

    #[Override]
    protected function getFixedLengthBinarySecretFactory(): FixedLengthHashFactory
    {
        return $this->fixedLengthHashFactory ??= FixedLengthHashFactory::asMeasuredInBytes(static::getLengthInBytes());
    }

    #[Override]
    public static function getNamePattern(): string
    {
        return 'hash%d';
    }
}
