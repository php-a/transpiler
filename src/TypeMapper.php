<?php

declare(strict_types=1);

namespace PhpA\Compiler;

final class TypeMapper
{
    /** @var array<string, string> */
    private const TYPES = [
        's' => 'string',
        'i' => 'int',
        'b' => 'bool',
        'f' => 'float',
        'arr' => 'array',
        'void' => 'void',
    ];

    public function toPhp(string $type): string
    {
        if (!isset(self::TYPES[$type])) {
            throw new CompilerException("Unsupported type '{$type}'.");
        }

        return self::TYPES[$type];
    }

    public function isSupported(string $type): bool
    {
        return isset(self::TYPES[$type]);
    }
}
