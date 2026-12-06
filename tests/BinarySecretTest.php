<?php

declare(strict_types=1);

namespace Lamansky\Hash\Tests;

use Lamansky\Hash\BinarySecret;
use Lamansky\Hash\Exception\EmptyStringException;
use Lamansky\Hash\Exception\InvalidHexStringException;
use Lamansky\Hash\Exception\NonByteAlignedHexStringLengthException;
use PHPUnit\Framework\TestCase;

final class BinarySecretTest extends TestCase
{
    public function testFromByteString(): void
    {
        $byteString = hash('sha256', 'test', binary: true);
        $binary = BinarySecret::fromByteString($byteString);
        $this->assertInstanceOf(BinarySecret::class, $binary);
        $this->assertSame($byteString, $binary->byteString);
    }

    public function testFromByteStringRejectsEmptyStringException(): void
    {
        $this->expectException(EmptyStringException::class);

        BinarySecret::fromByteString('');
    }

    public function testFromByteAlignedHexString(): void
    {
        $hexString = hash('sha256', 'test', binary: false);
        $binary = BinarySecret::fromByteAlignedHexString($hexString);
        $this->assertInstanceOf(BinarySecret::class, $binary);
        $this->assertSame($hexString, $binary->hexString);
    }

    public function testFromByteAlignedHexStringAcceptsUppercase(): void
    {
        $binary = BinarySecret::fromByteAlignedHexString('00FF');

        $this->assertSame("\x00\xff", $binary->byteString);
        $this->assertSame('00ff', $binary->hexString);
    }

    public function testFromByteAlignedHexStringRejectsEmptyStringException(): void
    {
        $this->expectException(EmptyStringException::class);

        BinarySecret::fromByteAlignedHexString('');
    }

    public function testFromByteAlignedHexStringRejectsOddLength(): void
    {
        $this->expectException(NonByteAlignedHexStringLengthException::class);

        BinarySecret::fromByteAlignedHexString('abc');
    }

    public function testFromByteAlignedHexStringRejectsNonHexCharacters(): void
    {
        $this->expectException(InvalidHexStringException::class);

        BinarySecret::fromByteAlignedHexString('0g');
    }

    public function testDerivedProperties(): void
    {
        $binary = BinarySecret::fromByteString("\x00\x7f\x80\xff");

        $this->assertSame(4, $binary->lengthInBytes);
        $this->assertSame(8, $binary->lengthInHexDigits);
        $this->assertSame(32, $binary->lengthInBits);
        $this->assertArraysAreEqual([0, 127, 128, 255], $binary->byteArray);
        $this->assertSame('007f80ff', $binary->hexString);
    }

    public function testToStringReturnsByteString(): void
    {
        $byteString = "\x00\xff";
        $binary = BinarySecret::fromByteString($byteString);

        $this->assertSame($byteString, (string) $binary);
    }

    public function testEquals(): void
    {
        $binary = BinarySecret::fromByteString("\x00\xff");

        $this->assertTrue($binary->equals(BinarySecret::fromByteString("\x00\xff")));
        $this->assertFalse($binary->equals(BinarySecret::fromByteString("\x00\xfe")));
        $this->assertFalse($binary->equals(BinarySecret::fromByteString("\x00\xff\x00")));
    }

    public function testEqualsStringAcceptsByteAndHexStrings(): void
    {
        $binary = BinarySecret::fromByteString("\x00\xff");

        $this->assertTrue($binary->equalsString("\x00\xff"));
        $this->assertTrue($binary->equalsString('00FF'));
    }

    public function testEqualsStringReturnsFalseForEmptyStringException(): void
    {
        $binary = BinarySecret::fromByteString("\x00\xff");

        $this->assertFalse($binary->equalsString(''));
    }

    public function testEqualsStringReturnsFalseForInvalidStrings(): void
    {
        $binary = BinarySecret::fromByteString("\x00\xff");

        $this->assertFalse($binary->equalsString('wrong length'));
        $this->assertFalse($binary->equalsString('0gff'));
        $this->assertFalse($binary->equalsString('00fe'));
    }
}
