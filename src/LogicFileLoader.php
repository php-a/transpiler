<?php

declare(strict_types=1);

namespace PhpA\Compiler;

final class LogicFileLoader
{
    /**
     * @return array<string, mixed>
     */
    public function load(string $path): array
    {
        if (!is_file($path)) {
            throw new CompilerException("Logic file not found: {$path}");
        }

        $json = file_get_contents($path);
        if ($json === false) {
            throw new CompilerException("Unable to read logic file: {$path}");
        }

        try {
            $data = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException $exception) {
            throw new CompilerException('Invalid JSON: ' . $exception->getMessage(), 0, $exception);
        }

        if (!is_array($data) || array_is_list($data)) {
            throw new CompilerException('Logic file must contain a JSON object of node definitions.');
        }

        return $data;
    }
}
