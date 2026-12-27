<?php

declare(strict_types=1);

namespace App\Core;

final class Request
{
    /**
     * @param array<array-key, mixed> $query
     * @param array<array-key, mixed> $body
     * @param array<array-key, mixed> $files
     */
    public function __construct(
        public readonly string $method,
        public readonly string $path,
        public readonly array $query = [],
        public readonly array $body = [],
        public readonly array $files = [],
        public readonly string $ip = '0.0.0.0',
    ) {
    }

    public static function fromGlobals(string $basePath): self
    {
        $uri = $_SERVER['REQUEST_URI'] ?? '/';
        $path = rawurldecode((string) parse_url(is_string($uri) ? $uri : '/', PHP_URL_PATH));
        if ($basePath !== '' && ($path === $basePath || str_starts_with($path, $basePath . '/'))) {
            $path = substr($path, strlen($basePath));
        }
        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

        return new self(
            is_string($method) ? $method : 'GET',
            '/' . trim($path, '/'),
            $_GET,
            $_POST,
            $_FILES,
            is_string($ip) ? $ip : '0.0.0.0',
        );
    }

    /** Trimmed text from the body, or an empty string when it is missing or not text. */
    public function text(string $key): string
    {
        return self::clean($this->body[$key] ?? null);
    }

    /** Untrimmed text, for passwords. */
    public function secret(string $key): string
    {
        $value = $this->body[$key] ?? null;

        return is_string($value) ? $value : '';
    }

    public function queryText(string $key): string
    {
        return self::clean($this->query[$key] ?? null);
    }

    public function int(string $key): int
    {
        return (int) filter_var($this->text($key), FILTER_VALIDATE_INT);
    }

    public function page(): int
    {
        return max(1, min(100000, (int) filter_var($this->queryText('page'), FILTER_VALIDATE_INT)));
    }

    /** @return array{name: string, tmp_name: string, size: int, error: int}|null */
    public function file(string $key): ?array
    {
        $file = $this->files[$key] ?? null;
        if (!is_array($file) || !is_string($file['name'] ?? null) || !is_string($file['tmp_name'] ?? null)) {
            return null;
        }
        $error = is_int($file['error'] ?? null) ? $file['error'] : UPLOAD_ERR_NO_FILE;
        if ($error === UPLOAD_ERR_NO_FILE) {
            return null;
        }

        return ['name' => $file['name'], 'tmp_name' => $file['tmp_name'], 'size' => (int) ($file['size'] ?? 0), 'error' => $error];
    }

    private static function clean(mixed $value): string
    {
        if (!is_string($value) || !mb_check_encoding($value, 'UTF-8')) {
            return '';
        }

        // Keep line breaks and tabs, drop other control characters.
        return trim((string) preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $value));
    }
}
