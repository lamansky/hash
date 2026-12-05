<?php

declare(strict_types=1);

namespace Lamansky\Hash\Tests;

use Lamansky\Hash\Exception\EmptyStringException;
use Lamansky\Hash\Exception\InvalidHexStringException;
use Lamansky\Hash\Exception\NonByteAlignedHexStringLengthException;
use Lamansky\Hash\Hash;
use PHPUnit\Framework\TestCase;

final class HashTest extends TestCase
{
    public function testFromByteString(): void
    {
        $byteString = hash('sha256', 'test', binary: true);
        $hash = Hash::fromByteString($byteString);
        $this->assertInstanceOf(Hash::class, $hash);
        $this->assertSame($byteString, $hash->byteString);
    }

    public function testFromByteStringRejectsEmptyString(): void
    {
        $this->expectException(EmptyStringException::class);

        Hash::fromByteString('');
    }

    public function testFromByteAlignedHexString(): void
    {
        $hexString = hash('sha256', 'test', binary: false);
        $hash = Hash::fromByteAlignedHexString($hexString);
        $this->assertInstanceOf(Hash::class, $hash);
        $this->assertSame($hexString, $hash->hexString);
    }

    public function testFromByteAlignedHexStringAcceptsUppercase(): void
    {
        $hash = Hash::fromByteAlignedHexString('00FF');

        $this->assertSame("\x00\xff", $hash->byteString);
        $this->assertSame('00ff', $hash->hexString);
    }

    public function testFromByteAlignedHexStringRejectsEmptyString(): void
    {
        $this->expectException(EmptyStringException::class);

        Hash::fromByteAlignedHexString('');
    }

    public function testFromByteAlignedHexStringRejectsOddLength(): void
    {
        $this->expectException(NonByteAlignedHexStringLengthException::class);

        Hash::fromByteAlignedHexString('abc');
    }

    public function testFromByteAlignedHexStringRejectsNonHexCharacters(): void
    {
        $this->expectException(InvalidHexStringException::class);

        Hash::fromByteAlignedHexString('0g');
    }

    public function testDerivedProperties(): void
    {
        $hash = Hash::fromByteString("\x00\x7f\x80\xff");

        $this->assertSame(4, $hash->lengthInBytes);
        $this->assertSame(8, $hash->lengthInHexDigits);
        $this->assertSame(32, $hash->lengthInBits);
        $this->assertArraysAreEqual([0, 127, 128, 255], $hash->byteArray);
        $this->assertSame('007f80ff', $hash->hexString);
    }

    public function testToStringReturnsByteString(): void
    {
        $byteString = "\x00\xff";
        $hash = Hash::fromByteString($byteString);

        $this->assertSame($byteString, (string) $hash);
    }

    public function testEquals(): void
    {
        $hash = Hash::fromByteString("\x00\xff");

        $this->assertTrue($hash->equals(Hash::fromByteString("\x00\xff")));
        $this->assertFalse($hash->equals(Hash::fromByteString("\x00\xfe")));
        $this->assertFalse($hash->equals(Hash::fromByteString("\x00\xff\x00")));
    }

    public function testEqualsStringAcceptsByteAndHexStrings(): void
    {
        $hash = Hash::fromByteString("\x00\xff");

        $this->assertTrue($hash->equalsString("\x00\xff"));
        $this->assertTrue($hash->equalsString('00FF'));
    }

    public function testEqualsStringReturnsFalseForEmptyString(): void
    {
        $hash = Hash::fromByteString("\x00\xff");

        $this->assertFalse($hash->equalsString(''));
    }

    public function testEqualsStringReturnsFalseForInvalidStrings(): void
    {
        $hash = Hash::fromByteString("\x00\xff");

        $this->assertFalse($hash->equalsString('wrong length'));
        $this->assertFalse($hash->equalsString('0gff'));
        $this->assertFalse($hash->equalsString('00fe'));
    }
}
