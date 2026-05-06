<?php

declare(strict_types=1);

namespace PhpA\Compiler\Tests;

use PhpA\Compiler\ExpressionCompiler;
use PhpA\Compiler\LogicCompiler;
use PHPUnit\Framework\TestCase;

final class LogicCompilerTest extends TestCase
{
    public function testGuardShorthandCompilation(): void
    {
        $lines = $this->compiler()->compile([
            'p' => ['user_id:i'],
            'ret' => 'arr',
            'deps' => [],
            'logic' => ["??:user_id>0:{'err':'bad_user'}"],
        ]);

        self::assertSame([
            'if (!($user_id>0)) {',
            "    return ['err' => 'bad_user'];",
            '}',
        ], $lines);
    }

    public function testReturnShorthandCompilation(): void
    {
        $lines = $this->compiler()->compile([
            'p' => ['order:arr'],
            'ret' => 'arr',
            'deps' => [],
            'logic' => ['ret:order'],
        ]);

        self::assertSame(['return $order;'], $lines);
    }

    public function testDbInsertShorthandCompilation(): void
    {
        $lines = $this->compiler()->compile([
            'p' => ['user_id:i', 'total:f'],
            'ret' => 'arr',
            'deps' => ['db'],
            'logic' => ["order = db.i('orders', {'user_id':user_id,'total':total})"],
        ]);

        self::assertSame([
            "\$order = \$this->db->insert('orders', ['user_id' => \$user_id, 'total' => \$total]);",
        ], $lines);
    }

    private function compiler(): LogicCompiler
    {
        return new LogicCompiler(new ExpressionCompiler());
    }
}
