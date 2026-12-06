<?php

declare(strict_types=1);

namespace Lamansky\Hash\Tests;

use Lamansky\Hash\Exception\UnsupportedHashAlgorithmException;
use Lamansky\Hash\Hash;
use Lamansky\Hash\HashAlgorithm;
use PHPUnit\Framework\TestCase;

final class HashAlgorithmTest extends TestCase
{
    public function testIsIdentifierValid(): void
    {
        $this->assertTrue(HashAlgorithm::isIdentifierValid('sha256'));
        $this->assertFalse(HashAlgorithm::isIdentifierValid('invalid-algorithm'));
    }

    public function testConstructorRejectsInvalidAlgorithmAndIncludesInvalidIdentifierInException(): void
    {
        $identifier = 'invalid-algorithm';

        try {
            new HashAlgorithm($identifier);
            $this->fail('Expected UnsupportedHashAlgorithmException not thrown');
        } catch (UnsupportedHashAlgorithmException $exception) {
            $this->assertSame($identifier, $exception->invalidValue);
        }
    }

    public function testStaticConstructors(): void
    {
        $string = 'test';

        foreach ([
            'sha256' => HashAlgorithm::sha256(),
            'sha384' => HashAlgorithm::sha384(),
            'sha512' => HashAlgorithm::sha512(),
        ] as $algorithmIdentifier => $algorithm) {
            $this->assertInstanceOf(HashAlgorithm::class, $algorithm);
            $this->assertSame($algorithm->hash($string)->byteString, hash($algorithmIdentifier, $string, binary: true));
        }
    }

    public function testEquals(): void
    {
        $sha256a = new HashAlgorithm('sha256');
        $sha256b = new HashAlgorithm('sha256');
        $this->assertTrue($sha256a->equals($sha256b));

        $sha384 = new HashAlgorithm('sha384');
        $this->assertFalse($sha256a->equals($sha384));
    }

    public function testHashAcceptsTextAndBinaryData(): void
    {
        foreach (['sha256', 'sha384', 'sha512'] as $algorithmIdentifier) {
            $algorithm = new HashAlgorithm($algorithmIdentifier);

            foreach (['test', "\x00\xffbinary\x80"] as $data) {
                $hash = $algorithm->hash($data);
                $this->assertInstanceOf(Hash::class, $hash);
                $this->assertSame($hash->byteString, hash($algorithmIdentifier, $data, binary: true));
            }
        }
    }

    public function testHashProducesHashWithSelfAsAlgorithm(): void
    {
        $string = 'test';

        foreach (['sha256', 'sha384', 'sha512'] as $algorithmIdentifier) {
            $algorithm = new HashAlgorithm($algorithmIdentifier);
            $hash = $algorithm->hash($string);
            $this->assertSame($algorithm, $hash->algorithm);
        }
    }
}
