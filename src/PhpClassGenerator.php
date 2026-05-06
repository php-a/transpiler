<?php

declare(strict_types=1);

namespace PhpA\Compiler;

final class PhpClassGenerator
{
    public function __construct(
        private readonly TypeMapper $typeMapper,
        private readonly LogicCompiler $logicCompiler
    ) {
    }

    /**
     * @param array<string, mixed> $nodes
     */
    public function generate(string $className, array $nodes): string
    {
        $dependencies = $this->dependencies($nodes);
        $lines = ['<?php', '', 'declare(strict_types=1);', '', "final class {$className}", '{'];

        foreach ($dependencies as $dependency) {
            $lines[] = "    private object \${$dependency};";
        }

        if ($dependencies !== []) {
            $lines[] = '';
            $params = implode(', ', array_map(fn (string $dependency): string => "object \${$dependency}", $dependencies));
            $lines[] = "    public function __construct({$params})";
            $lines[] = '    {';
            foreach ($dependencies as $dependency) {
                $lines[] = "        \$this->{$dependency} = \${$dependency};";
            }
            $lines[] = '    }';
        }

        foreach ($nodes as $name => $node) {
            $lines[] = '';
            $lines[] = $this->generateMethod($name, $node);
        }

        $lines[] = '}';
        $lines[] = '';

        return implode("\n", $lines);
    }

    /**
     * @param array<string, mixed> $nodes
     * @return list<string>
     */
    private function dependencies(array $nodes): array
    {
        $dependencies = [];
        foreach ($nodes as $node) {
            foreach ($node['deps'] as $dependency) {
                if (!in_array($dependency, $dependencies, true)) {
                    $dependencies[] = $dependency;
                }
            }
        }

        sort($dependencies);

        return $dependencies;
    }

    /**
     * @param array<string, mixed> $node
     */
    private function generateMethod(string $name, array $node): string
    {
        $params = [];
        foreach ($node['p'] as $parameter) {
            [$paramName, $type] = explode(':', $parameter, 2);
            $params[] = $this->typeMapper->toPhp($type) . " \${$paramName}";
        }

        $returnType = $this->typeMapper->toPhp($node['ret']);
        $lines = ["    public function {$name}(" . implode(', ', $params) . "): {$returnType}", '    {'];

        foreach ($this->logicCompiler->compile($node) as $compiledLine) {
            $lines[] = '        ' . str_replace("\n", "\n        ", $compiledLine);
        }

        $lines[] = '    }';

        return implode("\n", $lines);
    }
}
