# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/),
and this project adheres to [Semantic Versioning](https://semver.org/).

## [2.1.0] - 2026-12-05

### Security
- Conversion to/from hexadecimal is now constant-time.
- Byte/hex string parameters are now considered sensitive (e.g., by means of `#[SensitiveParameter]`)

### Changed
- `FixedLengthHashFactory` is now `FixedLengthBinarySecretFactory`; the old class name is deprecated.

### Added
- `BinarySecret` class (for binary sequences that aren’t hash digests)
- Doctrine types: `binary_secret_256bit` and `binary_secret_512bit` (with abstract `FixedLengthBinarySecretType` class for implementing other lengths)
- `EmptyStringException` (in lieu of `non-empty-string` parameter type) for `BinarySecret::fromByteString()`, `BinarySecret::fromByteAlignedHexString()`, and `FixedLengthBinarySecretFactory` method `createFromString()`
- `FixedLengthBinarySecretFactory` static constructors: `of256Bits()`, `of384Bits()`, `of512Bits()`
- `FixedLengthBinarySecretFactory` methods: `createFromByteString()` and `createFromByteAlignedHexString()`
- `Hash` property: `algorithm`
- `HashAlgorithm` static constructors: `sha256()`, `sha384()`, and `sha512()`
- `HashAlgorithm` method: `equals()`

## [2.0.0] - 2026-11-30

### ⚠️ Breaking Changes

- Minimum PHP version increased to 8.4 (from 7.0)
- Minimum Doctrine DBAL version increased to 4.x
- `Hash` constructor is now private (in favor of new static constructors `Hash::fromByteString()` and `Hash::fromByteAlignedHexString()`)
- Removed: `Hash::generateRandom()` (replaced with `FixedLengthHashFactory` method `createRandom()`)
- Removed: `Hash::generate()` (replaced with `HashAlgorithm` method `hash()`)
- Removed: `Hash` method `toHex()` (replaced with `hexString` property)
- Changed: `Hash` method `equals()` now accepts other `Hash` instances only (with string testing now being supported by the new `equalsString()` method)
- Security: Environments that can produce merely pseudo-randomness are no longer supported; attempting to randomly generate a hash when cryptographically secure randomness is unavailable will throw `\Random\RandomException`
- `\DomainException`, `\InvalidArgumentException`, and `\LengthException` have been replaced with custom exception classes

### Added

- `FixedLengthHashFactory` class
- `HashAlgorithm` class
- `Hash` static constructors: `fromByteString()` and `fromByteAlignedHexString()`
- `Hash` method: `equalsString()`
- `Hash` properties: `byteString`, `byteArray`, `hexString`, `lengthInBytes`, `lengthInHexDigits`, `lengthInBits`
- Code formatting (PHP-CS-Fixer) and static analysis (PHPStan)
- Custom exception hierarchy
- Tests (PHPUnit)

### Changed

- Package now excludes unnecessary files

## [1.0.0] - 2016-11-10

### Added
- Initial release (supporting PHP 7.0+)
