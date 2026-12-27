<?php

declare(strict_types=1);

namespace App\Core;

/** Length first, plus a blocklist. bcrypt ignores everything after 72 bytes, so longer input is refused. */
final class PasswordPolicy
{
    private const COMMON = [
        'password', 'passwrd', 'qwerty', 'qwertyuiop', 'letmein', 'welcome', 'iloveyou', 'sunshine', 'princess',
        'football', 'admin', 'administrator', 'student', 'botswana', 'gaborone', 'changeme', 'abc', 'monkey', 'dragon',
    ];

    public static function check(string $password): ?string
    {
        if (mb_strlen($password) < 10) {
            return 'Use at least 10 characters. A short phrase works well.';
        }
        if (strlen($password) > 72) {
            return 'Use 72 characters or fewer.';
        }
        // "Password123!" is still "password", so digits and symbols are ignored in this check.
        $letters = (string) preg_replace('/[^a-z]+/', '', strtolower($password));
        if (in_array($letters, self::COMMON, true) || count(array_unique(str_split($password))) < 5) {
            return 'That password is easy to guess. Try three or four unrelated words.';
        }

        return null;
    }

    public static function hash(string $password): string
    {
        return password_hash($password, PASSWORD_BCRYPT, ['cost' => getenv('APP_ENV') === 'testing' ? 4 : 12]);
    }
}
