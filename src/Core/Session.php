<?php

declare(strict_types=1);

namespace App\Core;

final class Session
{
    private const IDLE_SECONDS = 3600;

    /** @param array<array-key, mixed> $data */
    public function __construct(private array &$data, private readonly bool $native = false)
    {
        $last = $this->data['_seen'] ?? null;
        if (is_int($last) && $last < time() - self::IDLE_SECONDS) {
            $this->destroy();
        }
        $this->data['_seen'] = time();
    }

    public static function start(string $name, string $path, bool $secure): self
    {
        ini_set('session.use_strict_mode', '1');
        // PHP may otherwise clear sessions after 24 minutes, in the middle of a long form.
        ini_set('session.gc_maxlifetime', (string) self::IDLE_SECONDS);
        session_name($name);
        session_set_cookie_params(['path' => $path === '' ? '/' : $path, 'httponly' => true, 'secure' => $secure, 'samesite' => 'Lax']);
        session_start();

        return new self($_SESSION, true);
    }

    public function get(string $key): mixed
    {
        return $this->data[$key] ?? null;
    }

    public function set(string $key, mixed $value): void
    {
        $this->data[$key] = $value;
    }

    /** New session id on every privilege change, so a planted id is useless. */
    public function regenerate(): void
    {
        if ($this->native) {
            session_regenerate_id(true);
        }
        unset($this->data['_csrf']);
    }

    public function destroy(): void
    {
        $this->data = [];
        if ($this->native) {
            session_regenerate_id(true);
        }
    }

    public function csrf(): string
    {
        $token = $this->data['_csrf'] ?? null;
        if (!is_string($token)) {
            $token = bin2hex(random_bytes(32));
            $this->data['_csrf'] = $token;
        }

        return $token;
    }

    public function csrfMatches(string $given): bool
    {
        return $given !== '' && hash_equals($this->csrf(), $given);
    }

    public function flash(string $type, string $message): void
    {
        $this->data['_flash'] = ['type' => $type, 'message' => $message];
    }

    /** @return array{type: string, message: string}|null */
    public function pullFlash(): ?array
    {
        $flash = $this->data['_flash'] ?? null;
        unset($this->data['_flash']);

        /** @var array{type: string, message: string}|null */
        return is_array($flash) ? $flash : null;
    }
}
