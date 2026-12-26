# Changelog

All notable changes to `jdz/output`. Versions follow [semver](https://semver.org/): a major drops a
PHP version or breaks an API, a minor adds or deprecates, a patch fixes.

## 3.0.0 — 2026-12-26

PHP >= 8.5, tested on 8.5 and 8.6. The 2.1 line stays open for fixes on PHP 8.2 to 8.4. How to move:
[UPGRADE.md](UPGRADE.md).

### Changed

- The constructor takes `?bool $echo` instead of `?string $mode`: `'CLI'` or `'web'` silently buffered
  without echo.
- `add()`, `step()`, `error()`, `warn()`, `info()` and `dump()` return the `Output`: calls chain.
- `Output` is final.
- `declare(strict_types=1)` in every file.

### Removed

- The `int` half of `setVerbosity()`, kept in 2.0.0 for the 1.x constants: it takes a `Verbosity`.
- The protected `setPermissions()`.

### Tests

- PHPUnit 13.

## 2.1.0 — 2026-12-19

Compatibility release: PHP >= 8.2 kept, tested on PHP 8.2 to 8.6 with zero deprecations.

### Fixed

- `toFile()` refuses a path with a NUL byte with its own `RuntimeException` ("Dump output path is not
  valid.") on every PHP version. PHP 8.6 made `is_writable()` / `is_file()` throw a `ValueError` on
  it; before 8.6 it ended as "Error dumping output".
- `toFile('0')` writes a file named `0` (it was refused with the empty path).
- A new dump file whose mode cannot be set (an error handler that throws on warnings) is no longer
  reported as a failed dump: the file is written, the `0644` is best effort.

### Documented

- Docblocks on the class, the enum and every method.
- README: custom tags are kept at every verbosity but `NONE` (decided: kept as they are); a tag is
  matched lower-cased and shown upper-cased; the real padding rule (7 columns, then a space); the
  exceptions and file mode of `toFile()`; an unknown integer verbosity throws a `ValueError`.
- What 3.0.0 changes: [UPGRADE.md](UPGRADE.md).

### Other

- `failOnDeprecation` in `phpunit.xml`; composer description and keywords.

## 2.0.3 — 2026-10-11

- `toFile()` leaves a new file at `0644` and an existing one at its own mode (every dump was
  `chmod 0777`, world-writable).
- The tag is matched lower-cased: `add($message, 'ERROR')` is filtered like `error()` (it passed
  whatever the verbosity).

## 2.0.2 — 2026-10-10

- `toFile()` throws a `RuntimeException` when the write fails (it used to pass silently).
- A tag of six letters or more is separated from its message (`[CUSTOM] message`, it was glued).

## 2.0.1 — 2026-04-09

- Requires PHP >= 8.2; PHPUnit 11.

## 2.0.0 — 2025-12-07

- **Breaking:** the `Output::VERBOSITY_*` constants are gone — use the `Verbosity` enum (or its
  integer values).
- The `Verbosity` backed enum, with `includes()` and `description()`.

## 1.0.0 — 2025-08-08

- Initial release: output handling with verbosity levels, CLI detection and console output, file
  export.
