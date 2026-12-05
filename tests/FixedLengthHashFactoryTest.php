<?php

declare(strict_types=1);

namespace Lamansky\Hash\Tests;

use Lamansky\Hash\Exception\EmptyStringException;
use Lamansky\Hash\Exception\InvalidHexStringException;
use Lamansky\Hash\Exception\MismatchedStringLengthException;
use Lamansky\Hash\Exception\NonByteAlignedBitLengthException;
use Lamansky\Hash\FixedLengthHashFactory;
use Lamansky\Hash\Hash;
use PHPUnit\Framework\TestCase;
use Throwable;

use function count;
use function strlen;

final class FixedLengthHashFactoryTest extends TestCase
{
    public function testAsMeasuredInBitsAcceptsOnlyByteAlignedValues(): void
    {
        $bitsToTest = 512;
        $bitsTested = 0;

        for ($bits = 1; $bits <= $bitsToTest; $bits++) {
            if ($bits % 8 === 0) {
                $this->assertSame(FixedLengthHashFactory::asMeasuredInBits($bits)->lengthInBytes, $bits / 8);
                $bitsTested++;
            } else {
                try {
                    FixedLengthHashFactory::asMeasuredInBits($bits);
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
            $this->assertSame(FixedLengthHashFactory::asMeasuredInBytes($bytes)->lengthInBytes, $bytes);
            $this->assertSame(FixedLengthHashFactory::asMeasuredInBits($bytes * 8)->lengthInBytes, $bytes);
        }
    }

    public function testLengthInHexDigits(): void
    {
        for ($bytes = 1; $bytes <= 64; $bytes++) {
            $this->assertSame(FixedLengthHashFactory::asMeasuredInBytes($bytes)->lengthInHexDigits, $bytes * 2);
            $this->assertSame(FixedLengthHashFactory::asMeasuredInBits($bytes * 8)->lengthInHexDigits, $bytes * 2);
        }
    }

    public function testLengthInBits(): void
    {
        for ($bytes = 1; $bytes <= 64; $bytes++) {
            $this->assertSame(FixedLengthHashFactory::asMeasuredInBytes($bytes)->lengthInBits, $bytes * 8);
            $this->assertSame(FixedLengthHashFactory::asMeasuredInBits($bytes * 8)->lengthInBits, $bytes * 8);
        }
    }

    public function testCommonBitLengthStaticConstructors(): void
    {
        $this->assertSame(FixedLengthHashFactory::of256Bits()->lengthInBits, 256);
        $this->assertSame(FixedLengthHashFactory::of384Bits()->lengthInBits, 384);
        $this->assertSame(FixedLengthHashFactory::of512Bits()->lengthInBits, 512);
    }

    public function testCreateFromByteString(): void
    {
        $byteString = hash('sha256', 'test', binary: true);
        $factory = FixedLengthHashFactory::of256Bits();
        $hashFromBytes = $factory->createFromByteString($byteString);

        $this->assertInstanceOf(Hash::class, $hashFromBytes);
        $this->assertSame($byteString, $hashFromBytes->byteString);
    }

    public function testCreateFromByteStringRejectsEmptyString(): void
    {
        $factory = FixedLengthHashFactory::of256Bits();

        $this->expectException(EmptyStringException::class);

        $factory->createFromByteString('');
    }

    public function testCreateFromByteStringRejectsMismatchedStringLength(): void
    {
        $byteString = hash('sha256', 'test', binary: true);
        $factory = FixedLengthHashFactory::of512Bits();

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
        $factory = FixedLengthHashFactory::of256Bits();

        $this->expectException(MismatchedStringLengthException::class);

        $factory->createFromByteString($hexString);
    }

    public function testCreateFromByteAlignedHexString(): void
    {
        $hexString = hash('sha256', 'test', binary: false);
        $factory = FixedLengthHashFactory::of256Bits();
        $hashFromHex = $factory->createFromString($hexString);

        $this->assertInstanceOf(Hash::class, $hashFromHex);
        $this->assertSame($hexString, $hashFromHex->hexString);
    }

    public function testCreateFromByteAlignedHexStringRejectsEmptyString(): void
    {
        $factory = FixedLengthHashFactory::of256Bits();

        $this->expectException(EmptyStringException::class);

        $factory->createFromByteAlignedHexString('');
    }

    public function testCreateFromByteAlignedHexStringRejectsMismatchedStringLength(): void
    {
        $factory = FixedLengthHashFactory::of256Bits();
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
        $factory = FixedLengthHashFactory::of256Bits();

        $this->expectException(MismatchedStringLengthException::class);

        $factory->createFromByteAlignedHexString($byteString);
    }

    public function testCreateFromByteAlignedHexStringRejectsInvalidHexString(): void
    {
        $factory = FixedLengthHashFactory::of256Bits();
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

        $factory = FixedLengthHashFactory::of256Bits();

        $hashFromBytes = $factory->createFromString($byteString);
        $hashFromHex = $factory->createFromString($hexString);

        $this->assertInstanceOf(Hash::class, $hashFromBytes);
        $this->assertInstanceOf(Hash::class, $hashFromHex);

        $this->assertSame($hexString, $hashFromBytes->hexString);
        $this->assertSame($byteString, $hashFromHex->byteString);
    }

    public function testCreateFromStringRejectsEmptyString(): void
    {
        $factory = FixedLengthHashFactory::of256Bits();

        $this->expectException(EmptyStringException::class);

        $factory->createFromString('');
    }

    public function testCreateFromStringRejectsMismatchedStringLength(): void
    {
        $factory = FixedLengthHashFactory::of256Bits();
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
        $factory = FixedLengthHashFactory::of256Bits();
        $hexString = str_repeat('f', 64);
        $this->assertSame(
            hex2bin($hexString),
            $factory->createFromString($hexString)->byteString,
        );

        $this->expectException(InvalidHexStringException::class);

        $factory->createFromString(str_repeat('g', 64));
    }

    public function testCreateRandomGeneratesUniqueHashes(): void
    {
        $tests = 100;

        $factory = FixedLengthHashFactory::of256Bits();
        $randomHashStrings = [];

        for ($i = 0; $i < $tests; $i++) {
            $hash = $factory->createRandom();
            $this->assertInstanceOf(Hash::class, $hash);
            $byteString = $hash->byteString;
            $this->assertSame(32, strlen($byteString));
            $randomHashStrings[] = $byteString;
        }

        $this->assertSame(count($randomHashStrings), count(array_unique($randomHashStrings)));
    }
}
