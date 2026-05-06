<?php

declare(strict_types=1);

namespace PhpA\Compiler;

final class LogicCompiler
{
    public function __construct(private readonly ExpressionCompiler $expressionCompiler)
    {
    }

    /**
     * @param array<string, mixed> $node
     * @return list<string>
     */
    public function compile(array $node): array
    {
        $variables = $this->parameterNames($node['p']);
        $dependencies = $node['deps'];
        $lines = [];

        foreach ($node['logic'] as $line) {
            $line = trim($line);

            if (str_starts_with($line, '??:')) {
                [$condition, $fallback] = $this->splitGuard(substr($line, 3));
                $compiledCondition = $this->expressionCompiler->compile($condition, $variables, $dependencies);
                $compiledFallback = $this->expressionCompiler->compile($fallback, $variables, $dependencies);
                $lines[] = "if (!({$compiledCondition})) {";
                $lines[] = "    return {$compiledFallback};";
                $lines[] = '}';
                continue;
            }

            if (str_starts_with($line, 'ret:')) {
                $value = trim(substr($line, 4));
                if ($node['ret'] === 'void') {
                    if ($value !== '') {
                        throw new CompilerException('Void return cannot include a value.');
                    }
                    $lines[] = 'return;';
                    continue;
                }

                $compiledValue = $this->expressionCompiler->compile($value, $variables, $dependencies);
                $lines[] = "return {$compiledValue};";
                continue;
            }

            if (preg_match('/^([a-zA-Z_][a-zA-Z0-9_]*)\s*=\s*(.+)$/', $line, $matches)) {
                $name = $matches[1];
                $value = $matches[2];
                $compiledValue = $this->expressionCompiler->compile($value, $variables, $dependencies);
                $lines[] = "\${$name} = {$compiledValue};";
                if (!in_array($name, $variables, true)) {
                    $variables[] = $name;
                }
                continue;
            }

            throw new CompilerException("Unsupported logic syntax '{$line}'.");
        }

        return $lines;
    }

    /**
     * @param list<string> $parameters
     * @return list<string>
     */
    private function parameterNames(array $parameters): array
    {
        $names = [];
        foreach ($parameters as $parameter) {
            [$name] = explode(':', $parameter, 2);
            $names[] = $name;
        }

        return $names;
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function splitGuard(string $text): array
    {
        $quote = null;
        $escaped = false;
        $depth = 0;
        $length = strlen($text);

        for ($i = 0; $i < $length; $i++) {
            $char = $text[$i];

            if ($quote !== null) {
                if ($escaped) {
                    $escaped = false;
                } elseif ($char === '\\') {
                    $escaped = true;
                } elseif ($char === $quote) {
                    $quote = null;
                }
                continue;
            }

            if ($char === '\'' || $char === '"') {
                $quote = $char;
                continue;
            }

            if ($char === '(' || $char === '[' || $char === '{') {
                $depth++;
            } elseif ($char === ')' || $char === ']' || $char === '}') {
                $depth--;
            }

            if ($char === ':' && $depth === 0) {
                $condition = trim(substr($text, 0, $i));
                $fallback = trim(substr($text, $i + 1));
                if ($condition === '' || $fallback === '') {
                    break;
                }

                return [$condition, $fallback];
            }
        }

        throw new CompilerException("Invalid guard syntax '??:{$text}'.");
    }
}
