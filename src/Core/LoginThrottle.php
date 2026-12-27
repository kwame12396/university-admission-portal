<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Slows down password guessing. The tight limit is per account and address together,
 * so a stranger cannot lock someone out just by typing their email.
 */
final class LoginThrottle
{
    public const PER_PAIR = 5;
    public const PER_ACCOUNT = 30;
    public const PER_ADDRESS = 30;
    public const MINUTES = 15;
    public const REGISTRATIONS_PER_HOUR = 60;
    private const REGISTER = ':register';

    public function __construct(private readonly Db $db)
    {
    }

    /**
     * Counts the attempt before the password is checked. Many guesses sent at the same moment
     * therefore see each other, and cannot all slip in under the limit.
     */
    public function allow(string $email, string $ip): bool
    {
        $email = mb_substr($email, 0, 150);
        $id = $this->db->insert('login_attempts', ['email' => $email, 'ip_address' => $ip]);
        if (!$this->overLimit($email, $ip)) {
            return true;
        }
        // Refused attempts are not kept, so trying again does not make the wait longer.
        $this->db->run('DELETE FROM login_attempts WHERE id = ?', [$id]);

        return false;
    }

    /** Generous, because a whole class may register from one campus address. */
    public function allowRegistration(string $ip): bool
    {
        $this->db->insert('login_attempts', ['email' => self::REGISTER, 'ip_address' => $ip]);

        return $this->db->int('SELECT COUNT(*) FROM login_attempts WHERE email = ? AND ip_address = ? AND attempted_at > NOW() - INTERVAL 1 HOUR', [self::REGISTER, $ip]) <= self::REGISTRATIONS_PER_HOUR;
    }

    private function overLimit(string $email, string $ip): bool
    {
        $row = $this->db->one(
            "SELECT COALESCE(SUM(email = ? AND ip_address = ?), 0) AS pair, COALESCE(SUM(email = ?), 0) AS account,
                    COALESCE(SUM(ip_address = ? AND email <> '" . self::REGISTER . "'), 0) AS address
             FROM login_attempts
             WHERE (email = ? OR ip_address = ?) AND attempted_at > NOW() - INTERVAL " . self::MINUTES . ' MINUTE',
            [$email, $ip, $email, $ip, $email, $ip],
        ) ?? [];

        return ($row['pair'] ?? 0) > self::PER_PAIR
            || ($row['account'] ?? 0) > self::PER_ACCOUNT
            || ($row['address'] ?? 0) > self::PER_ADDRESS;
    }

    public function clear(string $email, string $ip): void
    {
        $this->db->run('DELETE FROM login_attempts WHERE email = ? AND ip_address = ?', [$email, $ip]);
        $this->db->run('DELETE FROM login_attempts WHERE attempted_at < NOW() - INTERVAL 1 DAY');
    }

    /** After a password reset, which proves who the person is. */
    public function clearAccount(string $email): void
    {
        $this->db->run('DELETE FROM login_attempts WHERE email = ?', [$email]);
    }
}
