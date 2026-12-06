# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/),
and this project adheres to [Semantic Versioning](https://semver.org/).

## Upcoming Release

### Security
- Conversion to/from hexadecimal is now constant-time.
- Hash parameters are now considered sensitive (e.g., by means of `#[SensitiveParameter]`)

### Added
- `EmptyStringException` (in lieu of `non-empty-string` parameter type) for `Hash::fromByteString()`, `Hash::fromByteAlignedHexString()`, and `FixedLengthHashFactory` method `createFromString()`
- `FixedLengthHashFactory` static constructors: `of256Bits()`, `of384Bits()`, `of512Bits()`
- `FixedLengthHashFactory` methods: `createFromByteString()` and `createFromByteAlignedHexString()`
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
