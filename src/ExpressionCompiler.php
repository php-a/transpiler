<?php

declare(strict_types=1);

namespace PhpA\Compiler;

final class ExpressionCompiler
{
    /** @var list<string> */
    private const RESERVED = ['true', 'false', 'null'];

    /**
     * @param list<string> $variables
     * @param list<string> $dependencies
     */
    public function compile(string $expression, array $variables, array $dependencies): string
    {
        $expression = trim($expression);
        if ($expression === '') {
            throw new CompilerException('Expression cannot be empty.');
        }

        $expression = $this->compileObjects($expression, $variables, $dependencies);
        $segments = $this->splitStringLiterals($expression);

        foreach ($segments as $index => $segment) {
            if ($segment['quoted']) {
                continue;
            }

            $code = $segment['text'];
            $code = $this->compileDependencyCalls($code, $dependencies);
            $code = $this->compileVariables($code, $variables);
            $segments[$index]['text'] = $code;
        }

        return implode('', array_column($segments, 'text'));
    }

    /**
     * @return list<array{quoted: bool, text: string}>
     */
    private function splitStringLiterals(string $expression): array
    {
        $segments = [];
        $buffer = '';
        $inQuote = null;
        $escaped = false;

        $length = strlen($expression);
        for ($i = 0; $i < $length; $i++) {
            $char = $expression[$i];

            if ($inQuote !== null) {
                $buffer .= $char;
                if ($escaped) {
                    $escaped = false;
                    continue;
                }
                if ($char === '\\') {
                    $escaped = true;
                    continue;
                }
                if ($char === $inQuote) {
                    $segments[] = ['quoted' => true, 'text' => $buffer];
                    $buffer = '';
                    $inQuote = null;
                }
                continue;
            }

            if ($char === '\'' || $char === '"') {
                if ($buffer !== '') {
                    $segments[] = ['quoted' => false, 'text' => $buffer];
                    $buffer = '';
                }
                $buffer = $char;
                $inQuote = $char;
                continue;
            }

            $buffer .= $char;
        }

        if ($inQuote !== null) {
            throw new CompilerException('Unterminated string literal.');
        }

        if ($buffer !== '') {
            $segments[] = ['quoted' => false, 'text' => $buffer];
        }

        return $segments;
    }

    /**
     * @param list<string> $variables
     * @param list<string> $dependencies
     */
    private function compileObjects(string $code, array $variables, array $dependencies): string
    {
        while (($start = $this->findFirstOpeningBrace($code)) !== null) {
            $end = $this->findMatchingBrace($code, $start);
            if ($end === null) {
                throw new CompilerException('Unmatched object literal brace.');
            }

            $inner = substr($code, $start + 1, $end - $start - 1);
            $array = $this->compileObjectLiteral($inner, $variables, $dependencies);
            $code = substr($code, 0, $start) . $array . substr($code, $end + 1);
        }

        return $code;
    }

    private function findFirstOpeningBrace(string $code): ?int
    {
        $quote = null;
        $escaped = false;
        $length = strlen($code);

        for ($i = 0; $i < $length; $i++) {
            $char = $code[$i];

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

            if ($char === '{') {
                return $i;
            }
        }

        if ($quote !== null) {
            throw new CompilerException('Unterminated string literal.');
        }

        return null;
    }

    private function findMatchingBrace(string $code, int $start): ?int
    {
        $depth = 0;
        $quote = null;
        $escaped = false;
        $length = strlen($code);
        for ($i = $start; $i < $length; $i++) {
            $char = $code[$i];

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

            if ($char === '{') {
                $depth++;
            } elseif ($char === '}') {
                $depth--;
                if ($depth === 0) {
                    return $i;
                }
            }
        }

        return null;
    }

    /**
     * @param list<string> $variables
     * @param list<string> $dependencies
     */
    private function compileObjectLiteral(string $inner, array $variables, array $dependencies): string
    {
        if (trim($inner) === '') {
            return '[]';
        }

        $pairs = [];
        foreach ($this->splitTopLevel($inner, ',') as $pair) {
            $parts = $this->splitTopLevel($pair, ':');
            if (count($parts) !== 2) {
                throw new CompilerException("Invalid object literal entry '{$pair}'.");
            }

            $key = trim($parts[0]);
            if (!preg_match('/^([\'"])[a-zA-Z_][a-zA-Z0-9_]*\1$/', $key)) {
                throw new CompilerException("Object literal keys must be quoted identifiers: {$key}");
            }

            $value = $this->compile(trim($parts[1]), $variables, $dependencies);
            $pairs[] = "{$key} => {$value}";
        }

        return '[' . implode(', ', $pairs) . ']';
    }

    /**
     * @return list<string>
     */
    private function splitTopLevel(string $text, string $separator): array
    {
        $parts = [];
        $buffer = '';
        $depth = 0;
        $quote = null;
        $escaped = false;
        $length = strlen($text);

        for ($i = 0; $i < $length; $i++) {
            $char = $text[$i];

            if ($quote !== null) {
                $buffer .= $char;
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
                $buffer .= $char;
                continue;
            }

            if ($char === '(' || $char === '[' || $char === '{') {
                $depth++;
            } elseif ($char === ')' || $char === ']' || $char === '}') {
                $depth--;
            }

            if ($char === $separator && $depth === 0) {
                $parts[] = trim($buffer);
                $buffer = '';
                continue;
            }

            $buffer .= $char;
        }

        if ($quote !== null || $depth !== 0) {
            throw new CompilerException('Unbalanced expression syntax.');
        }

        $parts[] = trim($buffer);

        return $parts;
    }

    /**
     * @param list<string> $dependencies
     */
    private function compileDependencyCalls(string $code, array $dependencies): string
    {
        $methods = ['i' => 'insert', 'f' => 'find', 'u' => 'update'];
        foreach ($dependencies as $dependency) {
            foreach ($methods as $short => $method) {
                $code = preg_replace(
                    '/(?<![a-zA-Z0-9_$])' . preg_quote($dependency, '/') . '\.' . $short . '\s*\(/',
                    '$this->' . $dependency . '->' . $method . '(',
                    $code
                ) ?? $code;
            }
        }

        if (preg_match('/(?<![a-zA-Z0-9_$])([a-zA-Z_][a-zA-Z0-9_]*)\.([a-zA-Z_][a-zA-Z0-9_]*)\s*\(/', $code, $matches)) {
            throw new CompilerException("Unsupported dependency call '{$matches[1]}.{$matches[2]}'.");
        }

        return $code;
    }

    /**
     * @param list<string> $variables
     */
    private function compileVariables(string $code, array $variables): string
    {
        foreach ($variables as $variable) {
            $code = preg_replace('/(?<![a-zA-Z0-9_$>\-])\b' . preg_quote($variable, '/') . '\b(?![a-zA-Z0-9_])/', '$' . $variable, $code) ?? $code;
        }

        if (preg_match('/(?<![\$>\'\"])\b([a-zA-Z_][a-zA-Z0-9_]*)\b/', $code, $matches)) {
            $word = $matches[1];
            if (!in_array(strtolower($word), self::RESERVED, true) && !in_array($word, $variables, true)) {
                throw new CompilerException("Unsupported bare identifier '{$word}'.");
            }
        }

        return $code;
    }
}
