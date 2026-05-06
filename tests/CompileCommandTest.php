<?php

declare(strict_types=1);

namespace PhpA\Compiler\Tests;

use PhpA\Compiler\CompileCommand;
use PHPUnit\Framework\TestCase;

final class CompileCommandTest extends TestCase
{
    public function testEndToEndCompileProducesValidPhp(): void
    {
        $command = CompileCommand::createDefault();
        $exitCode = $command->run(['php-a', 'compile', __DIR__ . '/../examples/logic.json']);

        self::assertSame(0, $exitCode);

        $outputPath = __DIR__ . '/../generated/Logic.php';
        self::assertFileExists($outputPath);

        $php = file_get_contents($outputPath);
        self::assertIsString($php);
        self::assertStringContainsString('final class Logic', $php);
        self::assertStringContainsString('public function create_order(int $user_id, float $total): array', $php);
        self::assertStringContainsString('$this->db->insert', $php);

        $lintOutput = [];
        $lintExitCode = 0;
        exec('php -l ' . escapeshellarg($outputPath), $lintOutput, $lintExitCode);

        self::assertSame(0, $lintExitCode, implode("\n", $lintOutput));
    }
}
