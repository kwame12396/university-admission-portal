<?php

declare(strict_types=1);

namespace App\Core;

final class Response
{
    /** @param array<string, string> $headers */
    public function __construct(
        public readonly string $body = '',
        public readonly int $status = 200,
        public readonly array $headers = ['Content-Type' => 'text/html; charset=utf-8'],
        public readonly ?string $filePath = null,
    ) {
    }

    public static function redirect(string $path): self
    {
        return new self('', 303, ['Location' => url($path)]);
    }

    public static function download(string $filePath, string $name, string $mime): self
    {
        return new self('', 200, self::downloadHeaders($name, $mime) + ['Content-Length' => (string) filesize($filePath)], $filePath);
    }

    /**
     * @param list<string> $header
     * @param iterable<array<array-key, mixed>> $rows
     */
    public static function csv(string $name, array $header, iterable $rows): self
    {
        $out = fopen('php://temp', 'r+b');
        if ($out === false) {
            throw new \RuntimeException('Could not build the CSV file.');
        }
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, $header, ',', '"', '');
        foreach ($rows as $row) {
            fputcsv($out, array_map(self::csvCell(...), array_values($row)), ',', '"', '');
        }
        rewind($out);

        return new self((string) stream_get_contents($out), 200, self::downloadHeaders($name, 'text/csv; charset=utf-8'));
    }

    public function send(): void
    {
        http_response_code($this->status);
        foreach ($this->headers as $name => $value) {
            header("{$name}: {$value}");
        }
        if ($this->filePath !== null) {
            readfile($this->filePath);

            return;
        }
        echo $this->body;
    }

    /** Spreadsheets run cells that start with these characters as formulas, so they are quoted. */
    private static function csvCell(mixed $value): string
    {
        $text = is_scalar($value) ? (string) $value : '';

        return preg_match('/^[=+\-@\t\r]/', $text) === 1 && !is_numeric($text) ? "'" . $text : $text;
    }

    /** @return array<string, string> */
    private static function downloadHeaders(string $name, string $mime): array
    {
        $ascii = trim((string) preg_replace('/[^A-Za-z0-9._ -]+/', '_', $name)) ?: 'download';

        return [
            'Content-Type' => $mime,
            'Content-Disposition' => "attachment; filename=\"{$ascii}\"; filename*=UTF-8''" . rawurlencode($name),
        ];
    }
}
