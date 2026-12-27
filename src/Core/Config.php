<?php

declare(strict_types=1);

namespace App\Core;

use RuntimeException;

/** Settings from the environment, with an optional .env file for local use. */
final class Config
{
    /** @param array<string, string> $values */
    public function __construct(private readonly array $values)
    {
    }

    public static function load(string $envFile): self
    {
        $values = [];
        if (is_file($envFile)) {
            foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
                $line = trim($line);
                if ($line === '' || $line[0] === '#' || !str_contains($line, '=')) {
                    continue;
                }
                [$key, $value] = explode('=', $line, 2);
                $values[trim($key)] = trim(trim($value), "\"'");
            }
        }

        // Real environment variables win over the file.
        foreach (getenv() as $key => $value) {
            $values[$key] = $value;
        }

        return new self($values);
    }

    public function get(string $key, string $default = ''): string
    {
        return $this->values[$key] ?? $default;
    }

    public function int(string $key, int $default): int
    {
        return isset($this->values[$key]) && is_numeric($this->values[$key]) ? (int) $this->values[$key] : $default;
    }

    public function require(string $key): string
    {
        return $this->values[$key] ?? throw new RuntimeException("Missing setting: {$key}. Copy .env.example to .env first.");
    }

    public function isProduction(): bool
    {
        // Fail safe: anything that isn't explicitly local or testing is treated as production.
        return !in_array($this->get('APP_ENV', 'production'), ['local', 'testing'], true);
    }

    /** Path part of APP_URL, so the app also works in a subfolder such as /iams. */
    public function basePath(): string
    {
        return rtrim((string) parse_url($this->get('APP_URL'), PHP_URL_PATH), '/');
    }
}
