# PHP-A Compiler

Minimal JSON logic to PHP class compiler foundation.

## Compile

```bash
php bin/php-a compile examples/logic.json
```

The generated PHP file is written to `generated/` with one class per input JSON
file and one method per logic node.

## Tests

```bash
composer install
composer test
```

The test suite uses PHPUnit. The current environment must have the PHP
extensions required by PHPUnit, including `ext-dom`.

## Current Parser Limits

- Node type support is limited to `t: "fn"`.
- Parameters must use `name:type` with `s`, `i`, `b`, `f`, `arr`, or `void`.
- Logic supports only guards, assignments, returns, simple expressions, and
  `db.i`, `db.f`, `db.u` dependency shorthand.
- Object literals support quoted identifier keys and compile to PHP arrays.
- Unsupported syntax raises a compiler exception instead of trying to guess.
