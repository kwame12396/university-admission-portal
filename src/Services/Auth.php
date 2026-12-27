<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Config;
use App\Core\Db;
use App\Core\LoginThrottle;
use App\Core\Mailer;
use App\Core\PasswordPolicy;
use App\Core\Session;
use App\Core\UserError;
use App\Domain\User;

final class Auth
{
    private const RESET_MINUTES = 60;
    private const CONFIRM_MINUTES = 60 * 24 * 3;
    private const EMAIL_GAP_MINUTES = 5;

    private bool $resolved = false;
    private ?User $user = null;

    public function __construct(
        private readonly Db $db,
        private readonly Session $session,
        private readonly Mailer $mailer,
        private readonly Config $config,
    ) {
    }

    /** Re-read on every request, so changing a password ends other sessions at once. */
    public function user(): ?User
    {
        if ($this->resolved) {
            return $this->user;
        }
        $this->resolved = true;
        $id = $this->session->get('user_id');
        if (!is_int($id)) {
            return null;
        }

        $row = $this->db->one("SELECT * FROM users WHERE id = ? AND status = 'active'", [$id]);
        if ($row === null || $row['session_version'] !== $this->session->get('session_version')) {
            $this->session->destroy();

            return null;
        }

        return $this->user = new User(
            $id,
            (string) $row['email'],
            (string) $row['role'],
            (string) $row['full_name'],
        );
    }

    public function login(string $email, string $password, string $ip): int
    {
        $email = mb_strtolower($email);
        $throttle = new LoginThrottle($this->db);
        if (!$throttle->allow($email, $ip)) {
            throw new UserError('Too many attempts. Wait ' . LoginThrottle::MINUTES . ' minutes, or reset your password.');
        }

        $row = $this->db->one('SELECT id, password_hash, status, session_version FROM users WHERE email = ?', [$email]);
        // Unknown emails still cost one hash check, so response time does not reveal who has an account.
        $hash = $row === null ? '$2y$12$2Z//sxCcnYLwOR7GN0Uh7OsSaHlqha/XES.IeVaCYy9Hn4tVqHHlm' : (string) $row['password_hash'];
        $valid = password_verify($password, $hash);
        if ($row === null || !$valid) {
            throw new UserError('That email and password do not match an account.');
        }
        $throttle->clear($email, $ip);
        $id = (int) $row['id'];
        if ($row['status'] !== 'active') {
            $this->sendConfirmation($id);
            throw new UserError('Confirm your email address first. Open the link we have emailed you.');
        }
        if (password_needs_rehash($hash, PASSWORD_BCRYPT, ['cost' => $this->config->get('APP_ENV') === 'testing' ? 4 : 12])) {
            $this->db->update('users', $id, ['password_hash' => PasswordPolicy::hash($password)]);
        }
        $this->remember($id, (int) $row['session_version']);

        return $id;
    }

    public function logout(): void
    {
        $this->session->destroy();
        $this->user = null;
        $this->resolved = true;
    }

    /** Says nothing about whether the account exists. Unconfirmed accounts can use it too, because the link proves who owns the email. */
    public function requestReset(string $email): void
    {
        $row = $this->db->one("SELECT id, email, full_name FROM users WHERE email = ?", [mb_strtolower($email)]);
        if ($row === null || !$this->claimEmail((int) $row['id'])) {
            return;
        }
        $link = $this->issueLink((int) $row['id'], self::RESET_MINUTES);
        $this->mailer->send(
            (string) $row['email'],
            'Reset your admission portal password',
            "Hello {$row['full_name']}\n\nOpen this link within an hour to choose a new password:\n{$link}\n\nIf you did not ask for this, ignore this email. Your password has not changed.",
        );
    }

    /** People prove they own their email address before the account can be used. */
    public function sendConfirmation(int $userId): void
    {
        $row = $this->db->one("SELECT email, full_name FROM users WHERE id = ? AND status = 'pending'", [$userId]);
        if ($row === null || !$this->claimEmail($userId)) {
            return;
        }
        $link = $this->issueLink($userId, self::CONFIRM_MINUTES, '/confirm-email');
        $this->mailer->send(
            (string) $row['email'],
            'Confirm your email address',
            "Hello {$row['full_name']}\n\nOpen this link within three days to finish creating your admission portal account:\n{$link}\n\nIf you did not register, do not open it.",
        );
    }

    public function confirmEmail(string $token): bool
    {
        return $this->db->run(
            "UPDATE users SET status = 'active', reset_token_hash = NULL, reset_expires_at = NULL, link_sent_at = NULL WHERE reset_token_hash = ? AND reset_expires_at > ? AND status = 'pending'",
            [hash('sha256', $token), date('Y-m-d H:i:s')],
        ) === 1;
    }

    /** One email every few minutes for each account, so the forms cannot be used to flood an inbox. */
    private function claimEmail(int $userId): bool
    {
        return $this->db->run(
            'UPDATE users SET link_sent_at = ? WHERE id = ? AND (link_sent_at IS NULL OR link_sent_at <= ?)',
            [date('Y-m-d H:i:s'), $userId, date('Y-m-d H:i:s', time() - self::EMAIL_GAP_MINUTES * 60)],
        ) === 1;
    }

    public function issueLink(int $userId, int $minutes, string $path = '/reset-password'): string
    {
        $token = bin2hex(random_bytes(32));
        // Only the hash is stored, so a leaked database cannot be used to reset passwords.
        $this->db->update('users', $userId, [
            'reset_token_hash' => hash('sha256', $token),
            'reset_expires_at' => date('Y-m-d H:i:s', time() + $minutes * 60),
        ]);

        return rtrim($this->config->require('APP_URL'), '/') . $path . '?token=' . $token;
    }

    public function userForToken(string $token): ?int
    {
        $row = $this->db->one(
            "SELECT id FROM users WHERE reset_token_hash = ? AND reset_expires_at > ?",
            [hash('sha256', $token), date('Y-m-d H:i:s')],
        );

        return $row === null ? null : (int) $row['id'];
    }

    /** Also signs the account out everywhere else, uses up any link and counts as confirming the email. */
    public function setPassword(int $userId, string $password): void
    {
        $this->db->run(
            "UPDATE users SET status = 'active', password_hash = ?, session_version = session_version + 1, reset_token_hash = NULL, reset_expires_at = NULL WHERE id = ?",
            [PasswordPolicy::hash($password), $userId],
        );
        $row = $this->db->one('SELECT email FROM users WHERE id = ?', [$userId]);
        (new LoginThrottle($this->db))->clearAccount((string) ($row['email'] ?? ''));
    }

    public function changePassword(User $user, string $current, string $new, string $ip): void
    {
        if (!(new LoginThrottle($this->db))->allow($user->email, $ip)) {
            throw new UserError('Too many attempts. Wait ' . LoginThrottle::MINUTES . ' minutes, then try again.');
        }
        $row = $this->db->one('SELECT password_hash FROM users WHERE id = ?', [$user->id]);
        if ($row === null || !password_verify($current, (string) $row['password_hash'])) {
            throw new UserError('Your current password is not correct.');
        }
        $this->setPassword($user->id, $new);
        $this->remember($user->id, $this->db->int('SELECT session_version FROM users WHERE id = ?', [$user->id]));
    }

    private function remember(int $userId, int $version): void
    {
        $this->session->regenerate();
        $this->session->set('user_id', $userId);
        $this->session->set('session_version', $version);
        $this->resolved = false;
    }
}
