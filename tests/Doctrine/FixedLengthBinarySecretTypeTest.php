<?php

declare(strict_types=1);

namespace Lamansky\Hash\Tests\Doctrine;

use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\ConversionException;
use Lamansky\Hash\BinarySecret;
use Lamansky\Hash\Doctrine\BinarySecret256BitType;
use Lamansky\Hash\Doctrine\BinarySecret512BitType;
use Lamansky\Hash\Exception\InvalidHexStringException;
use Lamansky\Hash\Exception\MismatchedStringLengthException;
use PHPUnit\Framework\TestCase;

final class FixedLengthBinarySecretTypeTest extends TestCase
{
    public function testTypeNamesSQLDeclarationsAndCommentHints(): void
    {
        foreach ([
            BinarySecret256BitType::class => 32,
            BinarySecret512BitType::class => 64,
        ] as $typeClass => $lengthInBytes) {
            $platform = $this->createMock(AbstractPlatform::class);
            $platform
                ->expects($this->once())
                ->method('getBinaryTypeDeclarationSQL')
                ->with(['length' => $lengthInBytes, 'fixed' => true])
                ->willReturn('binary-' . $lengthInBytes);

            $type = new $typeClass();

            $this->assertSame('binary_secret_' . $lengthInBytes * 8 . 'bit', $type->getName());
            $this->assertSame('binary-' . $lengthInBytes, $type->getSQLDeclaration([], $platform));
            $this->assertTrue($type->requiresSQLCommentHint($platform));
        }
    }

    public function testConvertToPHPValueAcceptsByteSequenceBinaryHexAndNull(): void
    {
        $type = new BinarySecret256BitType();
        $platform = $this->createStub(AbstractPlatform::class);
        $bytes = str_repeat("\xa5", 32);
        $secret = BinarySecret::fromByteString($bytes);

        $this->assertSame($secret, $type->convertToPHPValue($secret, $platform));
        $this->assertSame($bytes, $type->convertToPHPValue($bytes, $platform)?->byteString);
        $this->assertSame($bytes, $type->convertToPHPValue(bin2hex($bytes), $platform)?->byteString);
        $this->assertNull($type->convertToPHPValue(null, $platform));
    }

    public function testConvertToPHPValueRejectsNonStringValues(): void
    {
        $type = new BinarySecret256BitType();
        $platform = $this->createStub(AbstractPlatform::class);

        $this->expectException(ConversionException::class);

        $type->convertToPHPValue(123, $platform);
    }

    public function testConvertToPHPValueWrapsInvalidStringAsValueNotConvertible(): void
    {
        $type = new BinarySecret256BitType();
        $platform = $this->createStub(AbstractPlatform::class);

        try {
            $type->convertToPHPValue(str_repeat('g', 64), $platform);
            $this->fail('Expected ValueNotConvertible not thrown');
        } catch (ConversionException $exception) {
            $this->assertInstanceOf(InvalidHexStringException::class, $exception->getPrevious());
        }
    }

    public function testConvertToDatabaseValueReturnsBinaryOrNullAndWrapsInvalidStrings(): void
    {
        $type = new BinarySecret256BitType();
        $platform = $this->createStub(AbstractPlatform::class);
        $bytes = str_repeat("\xa5", 32);
        $secret = BinarySecret::fromByteString($bytes);

        $this->assertSame($bytes, $type->convertToDatabaseValue($secret, $platform));
        $this->assertSame($bytes, $type->convertToDatabaseValue($bytes, $platform));
        $this->assertSame($bytes, $type->convertToDatabaseValue(bin2hex($bytes), $platform));
        $this->assertNull($type->convertToDatabaseValue(null, $platform));
        $this->assertNull($type->convertToDatabaseValue('', $platform));

        try {
            $type->convertToDatabaseValue('wrong length', $platform);
            $this->fail('Expected ValueNotConvertible not thrown');
        } catch (ConversionException $exception) {
            $this->assertInstanceOf(MismatchedStringLengthException::class, $exception->getPrevious());
        }
    }
}
