<?php

declare(strict_types=1);

namespace PhpA\Compiler\Tests;

use PhpA\Compiler\NodeValidator;
use PhpA\Compiler\CompilerException;
use PhpA\Compiler\TypeMapper;
use PHPUnit\Framework\TestCase;

final class NodeValidatorTest extends TestCase
{
    public function testSchemaValidationFailure(): void
    {
        $validator = new NodeValidator(new TypeMapper());

        $this->expectException(CompilerException::class);
        $this->expectExceptionMessage("missing required key 'logic'");

        $validator->validate([
            'create_order' => [
                't' => 'fn',
                'p' => ['user_id:i'],
                'ret' => 'arr',
                'deps' => ['db'],
            ],
        ]);
    }
}
