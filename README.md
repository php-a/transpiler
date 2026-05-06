# PHP-A Compiler

PHP-A is an AI-first transpiler that converts a dense, structured JSON DSL into optimized native PHP classes.

Instead of writing traditional framework-heavy PHP filled with controllers, services, dependency wiring, and boilerplate, developers — or AI agents — define executable logic as compact declarative "nodes" inside `logic.json` files. The compiler then validates, parses, and transpiles those definitions into production-ready PHP artifacts.

The compiler is designed around a core idea:

> PHP is the runtime target — not the authoring language.

## What the Compiler Does

The compiler takes high-density JSON node definitions and transforms them into executable PHP classes with strongly defined inputs, outputs, dependency contracts, and logic execution flow.

During compilation it:

- Parses node definitions from JSON
- Validates structure and syntax
- Tokenizes and parses expression logic
- Resolves dependency calls
- Compiles guard/comparison expressions
- Generates optimized PHP class files
- Produces deterministic runtime artifacts
- Fails fast on invalid syntax or unsupported operations

The generated output is intended to be:

- Fast to execute
- Predictable
- Machine-generated
- Human-readable enough for debugging
- Stable for static analysis and testing

## Why It Exists

Traditional frameworks are optimized for humans.

PHP-A is optimized for AI-assisted development.

Modern AI systems waste significant context capacity traversing:

- Deep directory trees
- Framework conventions
- Boilerplate abstractions
- Repetitive service wiring
- Verbose object orchestration

PHP-A reduces that overhead by introducing a compact intermediate representation that AI agents can generate, reason about, mutate, and compile efficiently.

The result is:

- Lower token usage
- Reduced contextual drift
- More deterministic code generation
- Faster iteration cycles
- Cleaner runtime artifacts

## Current Compiler Features

The compiler currently supports:

- Primitive literals
  - strings
  - numbers
  - booleans
  - null
- Variable references
- Object literals
- Dependency method calls
- Comparison expressions
- Guard-style logic
- Strict syntax validation
- Parser/tokenizer-based expression compilation

Supported operators include:

- `>`
- `>=`
- `<`
- `<=`
- `==`
- `!=`
- `===`
- `!==`

## Example Flow

Source definition:

```json
{
  "name": "CanPurchase",
  "params": {
    "age": "int"
  },
  "return": "bool",
  "logic": [
    "age >= 18"
  ]
}
```

Compiled output:

```php
final class CanPurchase
{
    public function execute(int $age): bool
    {
        return $age >= 18;
    }
}
```

## Design Goals

PHP-A prioritizes:

- AI-native authoring
- Deterministic compilation
- Minimal abstraction overhead
- Explicit execution flow
- Schema-driven development
- Compile-time validation
- Runtime simplicity

The long-term vision is to treat PHP as a low-level execution target while enabling AI systems to operate against a far denser and more structured intermediate language.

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
