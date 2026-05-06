<?php

declare(strict_types=1);

namespace PhpA\Compiler;

final class CompileCommand
{
    public function __construct(
        private readonly LogicFileLoader $loader,
        private readonly NodeValidator $validator,
        private readonly PhpClassGenerator $generator
    ) {
    }

    public static function createDefault(): self
    {
        $typeMapper = new TypeMapper();
        $expressionCompiler = new ExpressionCompiler();

        return new self(
            new LogicFileLoader(),
            new NodeValidator($typeMapper),
            new PhpClassGenerator($typeMapper, new LogicCompiler($expressionCompiler))
        );
    }

    public function run(array $argv): int
    {
        if (($argv[1] ?? null) !== 'compile' || !isset($argv[2])) {
            fwrite(STDERR, "Usage: php bin/php-a compile path/to/logic.json\n");
            return 2;
        }

        try {
            $inputPath = $argv[2];
            $nodes = $this->loader->load($inputPath);
            $this->validator->validate($nodes);

            $className = $this->classNameFromPath($inputPath);
            $php = $this->generator->generate($className, $nodes);
            $outputDir = dirname(__DIR__) . '/generated';

            if (!is_dir($outputDir) && !mkdir($outputDir, 0775, true) && !is_dir($outputDir)) {
                throw new CompilerException("Unable to create output directory: {$outputDir}");
            }

            $outputPath = $outputDir . '/' . $className . '.php';
            if (file_put_contents($outputPath, $php) === false) {
                throw new CompilerException("Unable to write generated file: {$outputPath}");
            }

            fwrite(STDOUT, "Compiled {$inputPath} to {$outputPath}\n");
            return 0;
        } catch (CompilerException $exception) {
            fwrite(STDERR, "Compile failed: {$exception->getMessage()}\n");
            return 1;
        }
    }

    public function classNameFromPath(string $path): string
    {
        $base = pathinfo($path, PATHINFO_FILENAME);
        $className = str_replace(' ', '', ucwords(str_replace(['-', '_'], ' ', $base)));

        if ($className === '' || !preg_match('/^[A-Z][a-zA-Z0-9]*$/', $className)) {
            throw new CompilerException("Unable to derive class name from path: {$path}");
        }

        return $className;
    }
}
