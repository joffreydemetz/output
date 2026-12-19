# Upgrade guide

## From 2.x to 3.0.0

3.0.0 requires **PHP 8.5** and runs on 8.6. Everything below is announced in 2.1.0, so a 2.1 install
shows you what to change before you move.

### Changed

- **`setVerbosity()` takes a `Verbosity` only**: the `int` half, kept in 2.0.0 for the removed
  `Output::VERBOSITY_*` constants, goes. `setVerbosity(8)` becomes `setVerbosity(Verbosity::WARN)`
  (or `Verbosity::from(8)`).
- **The mode**: the constructor's free `?string $mode`, compared to `'cli'` (so `'CLI'` or `'web'`
  silently buffered without echo), becomes a typed choice (a `bool $echo` or an enum), still
  detected from the SAPI when not given.
- **`add()` and the five helpers** return the `Output`, like `setVerbosity()`, so calls chain.
- **`final`**: the class becomes final; the permission seam the tests use moves to a constructor
  collaborator. A subclass must wrap an `Output` instead.

Kept as it is: a custom tag is kept at every verbosity but `NONE`.

### Also in 3.0.0

- `declare(strict_types=1)` in every file, full parameter and return types.
- PHPUnit 13 for the package's own tests.
