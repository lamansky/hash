<?php

declare(strict_types=1);

namespace Lamansky\Hash\Tests;

use Lamansky\Hash\BinarySecret;
use Lamansky\Hash\Exception\EmptyStringException;
use Lamansky\Hash\Exception\InvalidHexStringException;
use Lamansky\Hash\Exception\MismatchedStringLengthException;
use Lamansky\Hash\Exception\NonByteAlignedBitLengthException;
use Lamansky\Hash\FixedLengthBinarySecretFactory;
use PHPUnit\Framework\TestCase;
use Throwable;

use function count;
use function strlen;

final class FixedLengthBinarySecretFactoryTest extends TestCase
{
    public function testAsMeasuredInBitsAcceptsOnlyByteAlignedValues(): void
    {
        $bitsToTest = 512;
        $bitsTested = 0;

        for ($bits = 1; $bits <= $bitsToTest; $bits++) {
            if ($bits % 8 === 0) {
                $this->assertSame(FixedLengthBinarySecretFactory::asMeasuredInBits($bits)->lengthInBytes, $bits / 8);
                $bitsTested++;
            } else {
                try {
                    FixedLengthBinarySecretFactory::asMeasuredInBits($bits);
                    $this->fail('Expected NonByteAlignedBitLengthException not thrown');
                } catch (NonByteAlignedBitLengthException) {
                    $bitsTested++;
                } catch (Throwable $e) {
                    $this->fail('Unexpected exception thrown: ' . $e->getMessage());
                }
            }
        }
        $this->assertSame($bitsToTest, $bitsTested);
    }

    public function testLengthInBytes(): void
    {
        for ($bytes = 1; $bytes <= 64; $bytes++) {
            $this->assertSame(FixedLengthBinarySecretFactory::asMeasuredInBytes($bytes)->lengthInBytes, $bytes);
            $this->assertSame(FixedLengthBinarySecretFactory::asMeasuredInBits($bytes * 8)->lengthInBytes, $bytes);
        }
    }

    public function testLengthInHexDigits(): void
    {
        for ($bytes = 1; $bytes <= 64; $bytes++) {
            $this->assertSame(FixedLengthBinarySecretFactory::asMeasuredInBytes($bytes)->lengthInHexDigits, $bytes * 2);
            $this->assertSame(FixedLengthBinarySecretFactory::asMeasuredInBits($bytes * 8)->lengthInHexDigits, $bytes * 2);
        }
    }

    public function testLengthInBits(): void
    {
        for ($bytes = 1; $bytes <= 64; $bytes++) {
            $this->assertSame(FixedLengthBinarySecretFactory::asMeasuredInBytes($bytes)->lengthInBits, $bytes * 8);
            $this->assertSame(FixedLengthBinarySecretFactory::asMeasuredInBits($bytes * 8)->lengthInBits, $bytes * 8);
        }
    }

    public function testCommonBitLengthStaticConstructors(): void
    {
        $this->assertSame(FixedLengthBinarySecretFactory::of256Bits()->lengthInBits, 256);
        $this->assertSame(FixedLengthBinarySecretFactory::of384Bits()->lengthInBits, 384);
        $this->assertSame(FixedLengthBinarySecretFactory::of512Bits()->lengthInBits, 512);
    }

    public function testCreateFromByteString(): void
    {
        $byteString = hash('sha256', 'test', binary: true);
        $factory = FixedLengthBinarySecretFactory::of256Bits();
        $secretFromBytes = $factory->createFromByteString($byteString);

        $this->assertInstanceOf(BinarySecret::class, $secretFromBytes);
        $this->assertSame($byteString, $secretFromBytes->byteString);
    }

    public function testCreateFromByteStringRejectsEmptyString(): void
    {
        $factory = FixedLengthBinarySecretFactory::of256Bits();

        $this->expectException(EmptyStringException::class);

        $factory->createFromByteString('');
    }

    public function testCreateFromByteStringRejectsMismatchedStringLength(): void
    {
        $byteString = hash('sha256', 'test', binary: true);
        $factory = FixedLengthBinarySecretFactory::of512Bits();

        try {
            $factory->createFromByteString($byteString);
            $this->fail('Expected MismatchedStringLengthException not thrown');
        } catch (MismatchedStringLengthException $exception) {
            $this->assertSame(strlen($byteString), $exception->invalidValue);
        }
    }

    public function testCreateFromByteStringRejectsHexStringOfValidLength(): void
    {
        $hexString = hash('sha256', 'test', binary: false);
        $factory = FixedLengthBinarySecretFactory::of256Bits();

        $this->expectException(MismatchedStringLengthException::class);

        $factory->createFromByteString($hexString);
    }

    public function testCreateFromByteAlignedHexString(): void
    {
        $hexString = hash('sha256', 'test', binary: false);
        $factory = FixedLengthBinarySecretFactory::of256Bits();
        $binaryFromHex = $factory->createFromByteAlignedHexString($hexString);

        $this->assertInstanceOf(BinarySecret::class, $binaryFromHex);
        $this->assertSame($hexString, $binaryFromHex->hexString);
    }

    public function testCreateFromByteAlignedHexStringRejectsEmptyString(): void
    {
        $factory = FixedLengthBinarySecretFactory::of256Bits();

        $this->expectException(EmptyStringException::class);

        $factory->createFromByteAlignedHexString('');
    }

    public function testCreateFromByteAlignedHexStringRejectsMismatchedStringLength(): void
    {
        $factory = FixedLengthBinarySecretFactory::of256Bits();
        $string = '0123456789abcdef';

        try {
            $factory->createFromByteAlignedHexString($string);
            $this->fail('Expected MismatchedStringLengthException not thrown');
        } catch (MismatchedStringLengthException $exception) {
            $this->assertSame(strlen($string), $exception->invalidValue);
        }
    }

    public function testCreateFromByteAlignedHexStringRejectsByteStringOfValidLength(): void
    {
        $byteString = hash('sha256', 'test', binary: true);
        $factory = FixedLengthBinarySecretFactory::of256Bits();

        $this->expectException(MismatchedStringLengthException::class);

        $factory->createFromByteAlignedHexString($byteString);
    }

    public function testCreateFromByteAlignedHexStringRejectsInvalidHexString(): void
    {
        $factory = FixedLengthBinarySecretFactory::of256Bits();
        $hexString = str_repeat('f', 64);
        $this->assertSame(
            hex2bin($hexString),
            $factory->createFromString($hexString)->byteString,
        );

        $this->expectException(InvalidHexStringException::class);

        $factory->createFromByteAlignedHexString(str_repeat('g', 64));
    }

    public function testCreateFromStringAcceptsByteAndHexStrings(): void
    {
        $byteString = hash('sha256', 'test', binary: true);
        $hexString = hash('sha256', 'test', binary: false);

        $factory = FixedLengthBinarySecretFactory::of256Bits();

        $secretFromBytes = $factory->createFromString($byteString);
        $secretFromHex = $factory->createFromString($hexString);

        $this->assertInstanceOf(BinarySecret::class, $secretFromBytes);
        $this->assertInstanceOf(BinarySecret::class, $secretFromHex);

        $this->assertSame($hexString, $secretFromBytes->hexString);
        $this->assertSame($byteString, $secretFromHex->byteString);
    }

    public function testCreateFromStringRejectsEmptyString(): void
    {
        $factory = FixedLengthBinarySecretFactory::of256Bits();

        $this->expectException(EmptyStringException::class);

        $factory->createFromString('');
    }

    public function testCreateFromStringRejectsMismatchedStringLength(): void
    {
        $factory = FixedLengthBinarySecretFactory::of256Bits();
        $string = '0123456789abcdef';

        try {
            $factory->createFromString($string);
            $this->fail('Expected MismatchedStringLengthException not thrown');
        } catch (MismatchedStringLengthException $exception) {
            $this->assertSame(strlen($string), $exception->invalidValue);
        }
    }

    public function testCreateFromStringRejectsInvalidHexString(): void
    {
        $factory = FixedLengthBinarySecretFactory::of256Bits();
        $hexString = str_repeat('f', 64);
        $this->assertSame(
            hex2bin($hexString),
            $factory->createFromString($hexString)->byteString,
        );

        $this->expectException(InvalidHexStringException::class);

        $factory->createFromString(str_repeat('g', 64));
    }

    public function testCreateRandomGeneratesUniqueBinarySecrets(): void
    {
        $tests = 100;

        $factory = FixedLengthBinarySecretFactory::of256Bits();
        $randomSecretByteStrings = [];

        for ($i = 0; $i < $tests; $i++) {
            $secret = $factory->createRandom();
            $this->assertInstanceOf(BinarySecret::class, $secret);
            $byteString = $secret->byteString;
            $this->assertSame(32, strlen($byteString));
            $randomSecretByteStrings[] = $byteString;
        }

        $this->assertSame(count($randomSecretByteStrings), count(array_unique($randomSecretByteStrings)));
    }
}
