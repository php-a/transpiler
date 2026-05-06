<?php

declare(strict_types=1);

namespace PhpA\Compiler\Tests;

use PhpA\Compiler\CompilerException;
use PhpA\Compiler\ExpressionCompiler;
use PHPUnit\Framework\TestCase;

final class ExpressionCompilerTest extends TestCase
{
    public function testLiterals(): void
    {
        $compiler = new ExpressionCompiler();

        self::assertSame("'text'", $compiler->compile("'text'", [], []));
        self::assertSame('"text"', $compiler->compile('"text"', [], []));
        self::assertSame('123', $compiler->compile('123', [], []));
        self::assertSame('12.5', $compiler->compile('12.5', [], []));
        self::assertSame('true', $compiler->compile('true', [], []));
        self::assertSame('false', $compiler->compile('FALSE', [], []));
        self::assertSame('null', $compiler->compile('null', [], []));
    }

    public function testVariableReferences(): void
    {
        self::assertSame('$user_id', $this->compiler()->compile('user_id', ['user_id'], []));
    }

    public function testObjectLiteral(): void
    {
        self::assertSame(
            "['user_id' => \$user_id, 'total' => \$total]",
            $this->compiler()->compile("{'user_id':user_id,'total':total}", ['user_id', 'total'], [])
        );
    }

    public function testDependencyCalls(): void
    {
        self::assertSame(
            "\$this->db->insert('orders', ['user_id' => \$user_id])",
            $this->compiler()->compile("db.i('orders', {'user_id':user_id})", ['user_id'], ['db'])
        );

        self::assertSame(
            "\$this->db->find('orders')",
            $this->compiler()->compile("db.f('orders')", [], ['db'])
        );

        self::assertSame(
            "\$this->db->update('orders', ['id' => \$id])",
            $this->compiler()->compile("db.u('orders', {'id':id})", ['id'], ['db'])
        );
    }

    public function testGuardExpressionAndComparisonOperators(): void
    {
        $compiler = $this->compiler();

        self::assertSame('$user_id>0', $compiler->compile('user_id>0', ['user_id'], []));
        self::assertSame('$user_id>=0', $compiler->compile('user_id>=0', ['user_id'], []));
        self::assertSame('$total<100', $compiler->compile('total<100', ['total'], []));
        self::assertSame('$total<=100', $compiler->compile('total<=100', ['total'], []));
        self::assertSame('$status==\'open\'', $compiler->compile("status=='open'", ['status'], []));
        self::assertSame('$status!=\'closed\'', $compiler->compile("status!='closed'", ['status'], []));
        self::assertSame('$status===\'open\'', $compiler->compile("status==='open'", ['status'], []));
        self::assertSame('$status!==\'closed\'', $compiler->compile("status!=='closed'", ['status'], []));
    }

    public function testInvalidSyntaxThrows(): void
    {
        $this->expectException(CompilerException::class);

        $this->compiler()->compile("db.x('orders')", [], ['db']);
    }

    public function testUnterminatedStringThrows(): void
    {
        $this->expectException(CompilerException::class);
        $this->expectExceptionMessage('Unterminated string literal.');

        $this->compiler()->compile("'open", [], []);
    }

    public function testUnsupportedBareIdentifierThrows(): void
    {
        $this->expectException(CompilerException::class);
        $this->expectExceptionMessage("Unsupported bare identifier 'missing'.");

        $this->compiler()->compile('missing', [], []);
    }

    private function compiler(): ExpressionCompiler
    {
        return new ExpressionCompiler();
    }
}
