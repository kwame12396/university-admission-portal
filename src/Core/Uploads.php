<?php

declare(strict_types=1);

namespace App\Core;

/** Stores files outside the web root under random names, after checking their real content. */
final class Uploads
{
    /** @param array<string, string> $allowed MIME type => extension */
    public function __construct(
        private readonly string $directory,
        private readonly array $allowed,
        private readonly int $maxBytes,
    ) {
    }

    /**
     * @param array{name: string, tmp_name: string, size: int, error: int} $file
     * @return array{stored_name: string, original_name: string, mime: string}
     */
    public function store(array $file): array
    {
        $limit = intdiv($this->maxBytes, 1024 * 1024);
        if (in_array($file['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) || $file['size'] > $this->maxBytes) {
            throw new UserError("That file is larger than {$limit} MB. Choose a smaller one.");
        }
        if ($file['error'] !== UPLOAD_ERR_OK || !is_file($file['tmp_name'])) {
            throw new UserError('The upload did not finish. Try again.');
        }

        $mime = (string) (new \finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        if (!isset($this->allowed[$mime])) {
            throw new UserError('That file type is not accepted. Use ' . strtoupper(implode(', ', $this->allowed)) . '.');
        }

        $stored = bin2hex(random_bytes(20)) . '.' . $this->allowed[$mime];
        // move_uploaded_file refuses anything PHP did not receive as an upload. Tests run on the command line and copy.
        $moved = PHP_SAPI === 'cli'
            ? copy($file['tmp_name'], $this->directory . '/' . $stored)
            : move_uploaded_file($file['tmp_name'], $this->directory . '/' . $stored);
        if (!$moved) {
            throw new \RuntimeException('Upload directory is not writable.');
        }

        return ['stored_name' => $stored, 'original_name' => self::safeName($file['name'], $this->allowed[$mime]), 'mime' => $mime];
    }

    /** The ending comes from the checked content, so a download can never arrive as a program such as .hta or .bat. */
    private static function safeName(string $name, string $extension): string
    {
        $base = pathinfo(basename(mb_scrub($name)), PATHINFO_FILENAME);
        // Also drops invisible characters, which can make an ending look like a different one.
        $base = trim((string) preg_replace('/\p{C}+/u', '', $base), ' .');

        return mb_substr($base === '' ? 'document' : $base, 0, 180) . '.' . $extension;
    }

    public function path(string $storedName): string
    {
        $path = $this->directory . '/' . basename($storedName);
        if (!is_file($path)) {
            throw HttpException::notFound('That file is no longer available.');
        }

        return $path;
    }

    public function delete(string $storedName): void
    {
        $path = $this->directory . '/' . basename($storedName);
        if (is_file($path)) {
            unlink($path);
        }
    }
}
