# Upgrade guide

## From 2.x to 3.0.0

3.0.0 requires **PHP 8.5** and runs on 8.6. On PHP 8.2 to 8.4, stay on the 2.1 line (`^2.1`): it still
gets fixes.

### Changed

| 2.x | 3.0.0 |
|---|---|
| `setVerbosity(8)` | `setVerbosity(Verbosity::WARN)`, or `Verbosity::from(8)` for a value read from a config; an int is a `TypeError` |
| `new Output('cli')` | `new Output(true)`: echo each line |
| `new Output('')` | `new Output(false)`: only buffer |
| `new Output()` | the same: echoes under the CLI SAPI |

- In a file without `strict_types`, PHP turns the old strings into the right booleans: `'cli'` is `true`,
  `''` is `false`. Any other string is `true` too, where 2.x only buffered. In a strict file a string is a
  `TypeError`.
- **`add()` and the five helpers** return the `Output`, like `setVerbosity()`, so calls chain.
- **`Output` is final.** Wrap an instance instead of extending it. The protected `setPermissions()`, there
  for the package's own tests, is gone.

### Also in 3.0.0

- `declare(strict_types=1)` in every file. It applies to the package's own code: how your code calls it
  does not change.
- PHPUnit 13 for the package's own tests.

Kept as it is: a custom tag is kept at every verbosity but `NONE`.
