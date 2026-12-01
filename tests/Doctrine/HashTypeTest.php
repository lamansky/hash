<?php

declare(strict_types=1);

namespace Lamansky\Hash\Tests\Doctrine;

use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\Exception\InvalidType;
use Doctrine\DBAL\Types\Exception\ValueNotConvertible;
use Lamansky\Hash\Doctrine\Hash256Type;
use Lamansky\Hash\Doctrine\Hash384Type;
use Lamansky\Hash\Doctrine\Hash512Type;
use Lamansky\Hash\Exception\InvalidHexStringException;
use Lamansky\Hash\Exception\MismatchedStringLengthException;
use Lamansky\Hash\Hash;
use PHPUnit\Framework\TestCase;

final class HashTypeTest extends TestCase
{
    public function testTypeNamesSQLDeclarationsAndCommentHints(): void
    {
        foreach ([
            Hash256Type::class => 32,
            Hash384Type::class => 48,
            Hash512Type::class => 64,
        ] as $typeClass => $lengthInBytes) {
            $platform = $this->createMock(AbstractPlatform::class);
            $platform
                ->expects($this->once())
                ->method('getBinaryTypeDeclarationSQL')
                ->with(['length' => $lengthInBytes, 'fixed' => true])
                ->willReturn('binary-' . $lengthInBytes);

            $type = new $typeClass();

            $this->assertSame('hash' . $lengthInBytes * 8, $type->getName());
            $this->assertSame('binary-' . $lengthInBytes, $type->getSQLDeclaration([], $platform));
            $this->assertTrue($type->requiresSQLCommentHint($platform));
        }
    }

    public function testConvertToPHPValueAcceptsHashBinaryHexAndNull(): void
    {
        $type = new Hash256Type();
        $platform = $this->createStub(AbstractPlatform::class);
        $bytes = str_repeat("\xa5", 32);
        $hash = Hash::fromByteString($bytes);

        $this->assertSame($hash, $type->convertToPHPValue($hash, $platform));
        $this->assertSame($bytes, $type->convertToPHPValue($bytes, $platform)?->byteString);
        $this->assertSame($bytes, $type->convertToPHPValue(bin2hex($bytes), $platform)?->byteString);
        $this->assertNull($type->convertToPHPValue(null, $platform));
    }

    public function testConvertToPHPValueRejectsNonStringValues(): void
    {
        $type = new Hash256Type();
        $platform = $this->createStub(AbstractPlatform::class);

        $this->expectException(InvalidType::class);

        $type->convertToPHPValue(123, $platform);
    }

    public function testConvertToPHPValueWrapsInvalidStringAsValueNotConvertible(): void
    {
        $type = new Hash256Type();
        $platform = $this->createStub(AbstractPlatform::class);

        try {
            $type->convertToPHPValue(str_repeat('g', 64), $platform);
            $this->fail('Expected ValueNotConvertible not thrown');
        } catch (ValueNotConvertible $exception) {
            $this->assertInstanceOf(InvalidHexStringException::class, $exception->getPrevious());
        }
    }

    public function testConvertToDatabaseValueReturnsBinaryOrNullAndWrapsInvalidStrings(): void
    {
        $type = new Hash256Type();
        $platform = $this->createStub(AbstractPlatform::class);
        $bytes = str_repeat("\xa5", 32);
        $hash = Hash::fromByteString($bytes);

        $this->assertSame($bytes, $type->convertToDatabaseValue($hash, $platform));
        $this->assertSame($bytes, $type->convertToDatabaseValue($bytes, $platform));
        $this->assertSame($bytes, $type->convertToDatabaseValue(bin2hex($bytes), $platform));
        $this->assertNull($type->convertToDatabaseValue(null, $platform));
        $this->assertNull($type->convertToDatabaseValue('', $platform));

        try {
            $type->convertToDatabaseValue('wrong length', $platform);
            $this->fail('Expected ValueNotConvertible not thrown');
        } catch (ValueNotConvertible $exception) {
            $this->assertInstanceOf(MismatchedStringLengthException::class, $exception->getPrevious());
        }
    }
}
