<?php

declare(strict_types=1);

namespace PhpA\Compiler;

final class ExpressionCompiler
{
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

        $tokens = (new ExpressionTokenizer())->tokenize($expression);
        $parser = new ExpressionParser($tokens, $variables, $dependencies);

        return $parser->parse();
    }
}

final class ExpressionTokenizer
{
    /**
     * @return list<ExpressionToken>
     */
    public function tokenize(string $expression): array
    {
        $tokens = [];
        $length = strlen($expression);

        for ($i = 0; $i < $length;) {
            $char = $expression[$i];

            if (ctype_space($char)) {
                $i++;
                continue;
            }

            if ($char === '\'' || $char === '"') {
                [$value, $i] = $this->readString($expression, $i);
                $tokens[] = new ExpressionToken('string', $value);
                continue;
            }

            if (ctype_alpha($char) || $char === '_') {
                [$value, $i] = $this->readIdentifier($expression, $i);
                $tokens[] = new ExpressionToken('identifier', $value);
                continue;
            }

            if (ctype_digit($char)) {
                [$value, $i] = $this->readNumber($expression, $i);
                $tokens[] = new ExpressionToken('number', $value);
                continue;
            }

            $three = substr($expression, $i, 3);
            if ($three === '===' || $three === '!==') {
                $tokens[] = new ExpressionToken('operator', $three);
                $i += 3;
                continue;
            }

            $two = substr($expression, $i, 2);
            if (in_array($two, ['>=', '<=', '==', '!='], true)) {
                $tokens[] = new ExpressionToken('operator', $two);
                $i += 2;
                continue;
            }

            if (in_array($char, ['>', '<'], true)) {
                $tokens[] = new ExpressionToken('operator', $char);
                $i++;
                continue;
            }

            if (in_array($char, ['{', '}', '(', ')', ',', ':', '.'], true)) {
                $tokens[] = new ExpressionToken($char, $char);
                $i++;
                continue;
            }

            throw new CompilerException("Unsupported expression character '{$char}'.");
        }

        $tokens[] = new ExpressionToken('eof', '');

        return $tokens;
    }

    /**
     * @return array{0: string, 1: int}
     */
    private function readString(string $expression, int $offset): array
    {
        $quote = $expression[$offset];
        $value = $quote;
        $escaped = false;
        $length = strlen($expression);

        for ($i = $offset + 1; $i < $length; $i++) {
            $char = $expression[$i];
            $value .= $char;

            if ($escaped) {
                $escaped = false;
                continue;
            }

            if ($char === '\\') {
                $escaped = true;
                continue;
            }

            if ($char === $quote) {
                return [$value, $i + 1];
            }
        }

        throw new CompilerException('Unterminated string literal.');
    }

    /**
     * @return array{0: string, 1: int}
     */
    private function readIdentifier(string $expression, int $offset): array
    {
        $length = strlen($expression);
        $i = $offset;

        while ($i < $length && (ctype_alnum($expression[$i]) || $expression[$i] === '_')) {
            $i++;
        }

        return [substr($expression, $offset, $i - $offset), $i];
    }

    /**
     * @return array{0: string, 1: int}
     */
    private function readNumber(string $expression, int $offset): array
    {
        $length = strlen($expression);
        $i = $offset;

        while ($i < $length && ctype_digit($expression[$i])) {
            $i++;
        }

        if ($i < $length && $expression[$i] === '.') {
            $i++;
            if ($i >= $length || !ctype_digit($expression[$i])) {
                throw new CompilerException('Invalid number literal.');
            }

            while ($i < $length && ctype_digit($expression[$i])) {
                $i++;
            }
        }

        return [substr($expression, $offset, $i - $offset), $i];
    }
}

final class ExpressionParser
{
    /** @var array<string, string> */
    private const DEPENDENCY_METHODS = [
        'i' => 'insert',
        'f' => 'find',
        'u' => 'update',
    ];

    /** @var list<string> */
    private const LITERALS = ['true', 'false', 'null'];

    private int $position = 0;

    /**
     * @param list<ExpressionToken> $tokens
     * @param list<string> $variables
     * @param list<string> $dependencies
     */
    public function __construct(
        private readonly array $tokens,
        private readonly array $variables,
        private readonly array $dependencies
    ) {
    }

    public function parse(): string
    {
        $expression = $this->parseExpression();
        $this->expect('eof');

        return $expression;
    }

    private function parseExpression(): string
    {
        $left = $this->parsePrimary();

        if ($this->peek()->type === 'operator') {
            $operator = $this->consume()->value;
            $right = $this->parsePrimary();

            return $left . $operator . $right;
        }

        return $left;
    }

    private function parsePrimary(): string
    {
        $token = $this->peek();

        if ($token->type === 'string' || $token->type === 'number') {
            return $this->consume()->value;
        }

        if ($token->type === 'identifier') {
            return $this->parseIdentifier();
        }

        if ($token->type === '{') {
            return $this->parseObjectLiteral();
        }

        throw new CompilerException("Unexpected token '{$token->value}' in expression.");
    }

    private function parseIdentifier(): string
    {
        $identifier = $this->expect('identifier')->value;

        if ($this->match('.')) {
            $method = $this->expect('identifier')->value;
            $this->expect('(');
            $args = $this->parseArgumentList();
            $this->expect(')');

            if (!in_array($identifier, $this->dependencies, true) || !isset(self::DEPENDENCY_METHODS[$method])) {
                throw new CompilerException("Unsupported dependency call '{$identifier}.{$method}'.");
            }

            return '$this->' . $identifier . '->' . self::DEPENDENCY_METHODS[$method] . '(' . implode(', ', $args) . ')';
        }

        $lower = strtolower($identifier);
        if (in_array($lower, self::LITERALS, true)) {
            return $lower;
        }

        if (in_array($identifier, $this->variables, true)) {
            return '$' . $identifier;
        }

        throw new CompilerException("Unsupported bare identifier '{$identifier}'.");
    }

    /**
     * @return list<string>
     */
    private function parseArgumentList(): array
    {
        if ($this->peek()->type === ')') {
            return [];
        }

        $args = [];
        do {
            $args[] = $this->parseExpression();
        } while ($this->match(','));

        return $args;
    }

    private function parseObjectLiteral(): string
    {
        $this->expect('{');

        if ($this->match('}')) {
            return '[]';
        }

        $pairs = [];
        do {
            $key = $this->expect('string')->value;
            if (!preg_match('/^([\'"])[a-zA-Z_][a-zA-Z0-9_]*\1$/', $key)) {
                throw new CompilerException("Object literal keys must be quoted identifiers: {$key}");
            }

            $this->expect(':');
            $pairs[] = $key . ' => ' . $this->parseExpression();
        } while ($this->match(','));

        $this->expect('}');

        return '[' . implode(', ', $pairs) . ']';
    }

    private function match(string $type): bool
    {
        if ($this->peek()->type !== $type) {
            return false;
        }

        $this->position++;

        return true;
    }

    private function expect(string $type): ExpressionToken
    {
        $token = $this->peek();
        if ($token->type !== $type) {
            throw new CompilerException("Expected token '{$type}', got '{$token->value}'.");
        }

        $this->position++;

        return $token;
    }

    private function consume(): ExpressionToken
    {
        return $this->tokens[$this->position++];
    }

    private function peek(): ExpressionToken
    {
        return $this->tokens[$this->position];
    }
}

final class ExpressionToken
{
    public function __construct(
        public readonly string $type,
        public readonly string $value
    ) {
    }
}
