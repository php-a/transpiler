<?php

declare(strict_types=1);

namespace PhpA\Compiler\Tests;

use PhpA\Compiler\TypeMapper;
use PHPUnit\Framework\TestCase;

final class TypeMapperTest extends TestCase
{
    public function testTypeMapping(): void
    {
        $mapper = new TypeMapper();

        self::assertSame('string', $mapper->toPhp('s'));
        self::assertSame('int', $mapper->toPhp('i'));
        self::assertSame('bool', $mapper->toPhp('b'));
        self::assertSame('float', $mapper->toPhp('f'));
        self::assertSame('array', $mapper->toPhp('arr'));
        self::assertSame('void', $mapper->toPhp('void'));
    }
}
