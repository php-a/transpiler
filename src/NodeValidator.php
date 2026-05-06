<?php

declare(strict_types=1);

namespace PhpA\Compiler;

final class NodeValidator
{
    private const REQUIRED_KEYS = ['t', 'p', 'ret', 'deps', 'logic'];

    public function __construct(private readonly TypeMapper $typeMapper)
    {
    }

    /**
     * @param array<string, mixed> $nodes
     */
    public function validate(array $nodes): void
    {
        foreach ($nodes as $name => $node) {
            $this->validateName($name);

            if (!is_array($node)) {
                throw new CompilerException("Node '{$name}' must be an object.");
            }

            foreach (self::REQUIRED_KEYS as $key) {
                if (!array_key_exists($key, $node)) {
                    throw new CompilerException("Node '{$name}' is missing required key '{$key}'.");
                }
            }

            if ($node['t'] !== 'fn') {
                throw new CompilerException("Node '{$name}' has unsupported t '{$node['t']}'. Only 'fn' is supported.");
            }

            if (!is_array($node['p']) || !array_is_list($node['p'])) {
                throw new CompilerException("Node '{$name}' p must be a list.");
            }

            foreach ($node['p'] as $parameter) {
                if (!is_string($parameter) || !preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*:[a-z]+$/', $parameter)) {
                    throw new CompilerException("Node '{$name}' has invalid parameter format.");
                }

                [, $type] = explode(':', $parameter, 2);
                if (!$this->typeMapper->isSupported($type)) {
                    throw new CompilerException("Node '{$name}' has unsupported parameter type '{$type}'.");
                }
                if ($type === 'void') {
                    throw new CompilerException("Node '{$name}' parameter type 'void' is not valid.");
                }
            }

            if (!is_string($node['ret']) || !$this->typeMapper->isSupported($node['ret'])) {
                throw new CompilerException("Node '{$name}' has unsupported return type.");
            }

            if (!is_array($node['deps']) || !array_is_list($node['deps'])) {
                throw new CompilerException("Node '{$name}' deps must be a list.");
            }

            foreach ($node['deps'] as $dependency) {
                $this->validateNameValue($dependency, "Node '{$name}' has invalid dependency name.");
            }

            if (!is_array($node['logic']) || !array_is_list($node['logic'])) {
                throw new CompilerException("Node '{$name}' logic must be a list.");
            }

            foreach ($node['logic'] as $line) {
                if (!is_string($line) || trim($line) === '') {
                    throw new CompilerException("Node '{$name}' logic entries must be non-empty strings.");
                }
            }
        }
    }

    private function validateName(string $name): void
    {
        $this->validateNameValue($name, "Invalid node name '{$name}'.");
    }

    private function validateNameValue(mixed $value, string $message): void
    {
        if (!is_string($value) || !preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $value)) {
            throw new CompilerException($message);
        }
    }
}
