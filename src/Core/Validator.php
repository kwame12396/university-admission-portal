<?php

declare(strict_types=1);

namespace App\Core;

use DateTimeImmutable;

/** Collects one clear message per field. */
final class Validator
{
    /** @var array<string, string> */
    public array $errors = [];

    public function __construct(private readonly Request $request)
    {
    }

    public function text(string $key, string $label, int $max, bool $required = true): string
    {
        $value = $this->request->text($key);
        if ($required && $value === '') {
            $this->fail($key, "Enter {$label}.");
        } elseif (mb_strlen($value) > $max) {
            $this->fail($key, "Keep this to {$max} characters or fewer.");
        }

        return $value;
    }

    /** Names go into emails, so anything that could pass for a link is refused. */
    public function personName(string $key, string $label): string
    {
        $value = $this->text($key, $label, 120);
        if ($value !== '' && preg_match("/^(?!.*\\.\\S)[\\p{L}\\p{M}][\\p{L}\\p{M}'’ .-]*$/uD", $value) !== 1) {
            $this->fail($key, 'Use letters, spaces, hyphens and apostrophes. Put a space after a full stop.');
        }

        return $value;
    }

    public function email(string $key = 'email'): string
    {
        $value = mb_strtolower($this->request->text($key));
        if (filter_var($value, FILTER_VALIDATE_EMAIL) === false || strlen($value) > 150) {
            $this->fail($key, 'Enter a full, valid email address.');
        }

        return $value;
    }

    public function phone(string $key = 'phone'): string
    {
        $value = $this->request->text($key);
        if (preg_match('/^\+?[0-9][0-9 \-]{6,18}$/D', $value) !== 1) {
            $this->fail($key, 'Enter a phone number using digits only, with the country code if you like.');
        }

        return $value;
    }

    public function int(string $key, string $label, int $min, int $max): int
    {
        $value = filter_var($this->request->text($key), FILTER_VALIDATE_INT);
        if ($value === false || $value < $min || $value > $max) {
            $this->fail($key, "Enter {$label} between {$min} and {$max}.");

            return $min;
        }

        return $value;
    }

    /** @param list<string> $allowed */
    public function choice(string $key, string $label, array $allowed): string
    {
        $value = $this->request->text($key);
        if (!in_array($value, $allowed, true)) {
            $this->fail($key, "Choose {$label}.");
        }

        return $value;
    }

    public function date(string $key, string $label): string
    {
        $value = $this->request->text($key);
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        if ($date === false || $date->format('Y-m-d') !== $value) {
            $this->fail($key, "Enter {$label} as a real date.");

            return date('Y-m-d');
        }

        return $value;
    }

    public function newPassword(string $key = 'password', string $confirmKey = 'password_confirm'): string
    {
        $value = $this->request->secret($key);
        $error = PasswordPolicy::check($value);
        if ($error !== null) {
            $this->fail($key, $error);
        } elseif ($value !== $this->request->secret($confirmKey)) {
            $this->fail($confirmKey, 'The two passwords do not match.');
        }

        return $value;
    }

    public function fail(string $key, string $message): void
    {
        $this->errors[$key] ??= $message;
    }

    public function ok(): bool
    {
        return $this->errors === [];
    }
}
