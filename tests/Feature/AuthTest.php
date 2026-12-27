<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domain\User;
use Tests\AppTestCase;

final class AuthTest extends AppTestCase
{
    private function email(int $userId): string
    {
        return (string) ($this->db->one('SELECT email FROM users WHERE id = ?', [$userId])['email'] ?? '');
    }

    public function testSignsInAndOut(): void
    {
        $id = $this->user(User::ADMIN);

        $this->assertRedirect('/home', $this->post('/sign-in', ['email' => strtoupper($this->email($id)), 'password' => self::PASSWORD]));
        self::assertSame(200, $this->get('/account')->status);
        $this->assertRedirect('/', $this->post('/sign-out'));
        $this->assertRedirect('/sign-in', $this->get('/home'));
    }

    public function testWrongPasswordAndUnknownEmailLookTheSame(): void
    {
        $id = $this->user();
        $message = 'That email and password do not match an account.';

        self::assertStringContainsString($message, $this->post('/sign-in', ['email' => $this->email($id), 'password' => 'wrong'])->body);
        self::assertStringContainsString($message, $this->post('/sign-in', ['email' => 'nobody@example.com', 'password' => 'wrong'])->body);
    }

    public function testFiveWrongPasswordsPauseThatAddressButNotOthers(): void
    {
        $email = $this->email($this->user());
        for ($i = 0; $i < 5; $i++) {
            $this->post('/sign-in', ['email' => $email, 'password' => 'wrong']);
        }

        self::assertStringContainsString('Too many attempts', $this->post('/sign-in', ['email' => $email, 'password' => self::PASSWORD])->body);
        $this->assertRedirect('/home', $this->post('/sign-in', ['email' => $email, 'password' => self::PASSWORD], [], '10.0.0.2'));
    }

    public function testFormsWithoutATokenAreRefused(): void
    {
        $this->signIn($this->user(User::ADMIN));

        self::assertSame(419, $this->post('/account', ['_csrf' => 'wrong'])->status);
    }

    public function testResetLinkIsEmailedAndNeverShown(): void
    {
        $id = $this->user();
        $old = $this->session = [];
        $response = $this->post('/forgot-password', ['email' => $this->email($id)]);
        $known = $this->flash();
        $files = $this->mailFiles();

        self::assertCount(1, $files);
        self::assertStringNotContainsString('token', $known . $response->body);
        preg_match('/token=([0-9a-f]{64})/', (string) file_get_contents($files[0]), $match);
        $token = $match[1] ?? '';
        self::assertNotSame($token, $this->db->one('SELECT reset_token_hash FROM users WHERE id = ?', [$id])['reset_token_hash'] ?? null);

        // The same answer for an email with no account, and no email sent.
        $this->session = $old;
        $this->post('/forgot-password', ['email' => 'nobody@example.com']);
        self::assertSame($known, $this->flash());
        self::assertCount(1, $this->mailFiles());

        // The link works once, and signs other devices out.
        $this->signIn($id);
        $other = $this->session;
        $this->session = [];
        $this->assertRedirect('/sign-in', $this->post('/reset-password', ['token' => $token, 'password' => 'green kettle moon', 'password_confirm' => 'green kettle moon']));
        self::assertSame(422, $this->post('/reset-password', ['token' => $token, 'password' => 'another good one', 'password_confirm' => 'another good one'])->status);
        $this->session = $other;
        $this->assertRedirect('/sign-in', $this->get('/home'));
        $this->assertRedirect('/home', $this->post('/sign-in', ['email' => $this->email($id), 'password' => 'green kettle moon']));
    }

    public function testAResetLiftsTheSignInPause(): void
    {
        $id = $this->user();
        for ($i = 0; $i < 6; $i++) {
            $this->post('/sign-in', ['email' => $this->email($id), 'password' => 'wrong']);
        }
        $new = ['password' => 'green kettle moon', 'password_confirm' => 'green kettle moon'];
        $this->post('/reset-password', $new + ['token' => substr($this->app()->auth->issueLink($id, 60), -64)]);
        $this->assertRedirect('/home', $this->post('/sign-in', ['email' => $this->email($id), 'password' => 'green kettle moon']));
    }

    public function testAnUnconfirmedAccountCanBeRecoveredByResettingThePassword(): void
    {
        $id = $this->user();
        $this->db->update('users', $id, ['status' => 'pending']);
        $this->post('/forgot-password', ['email' => $this->email($id)]);
        preg_match('/reset-password\?token=([0-9a-f]{64})/', (string) file_get_contents($this->mailFiles()[0]), $match);
        $this->post('/reset-password', ['token' => $match[1] ?? '', 'password' => 'green kettle moon', 'password_confirm' => 'green kettle moon']);

        $this->assertRedirect('/home', $this->post('/sign-in', ['email' => $this->email($id), 'password' => 'green kettle moon']));
    }

    public function testAResetEmailIsSentRightAfterConfirming(): void
    {
        $id = $this->user();
        $this->db->update('users', $id, ['status' => 'pending']);
        $this->app()->auth->sendConfirmation($id);
        preg_match('/token=([0-9a-f]{64})/', (string) file_get_contents($this->mailFiles()[0]), $match);
        $this->post('/confirm-email', ['token' => $match[1] ?? '']);
        $this->post('/forgot-password', ['email' => $this->email($id)]);

        self::assertCount(2, $this->mailFiles());
    }

    public function testExpiredResetLinksAreRefused(): void
    {
        $id = $this->user();
        $link = $this->app()->auth->issueLink($id, -1);
        $token = substr($link, -64);

        self::assertStringContainsString('expired', $this->get('/reset-password', ['token' => $token])->body);
    }

    public function testChangingPasswordNeedsTheCurrentOneAndKeepsThisDeviceSignedIn(): void
    {
        $this->signIn($this->user());
        $new = ['password' => 'green kettle moon', 'password_confirm' => 'green kettle moon'];

        self::assertSame(422, $this->post('/account', $new + ['current_password' => 'wrong'])->status);
        $this->assertRedirect('/account', $this->post('/account', $new + ['current_password' => self::PASSWORD]));
        self::assertSame(200, $this->get('/account')->status);
    }

    public function testGuessingTheCurrentPasswordIsLimited(): void
    {
        $this->signIn($this->user());
        $new = ['password' => 'green kettle moon', 'password_confirm' => 'green kettle moon'];
        for ($i = 0; $i < 5; $i++) {
            $this->post('/account', $new + ['current_password' => 'wrong']);
        }

        self::assertStringContainsString('Too many attempts', $this->post('/account', $new + ['current_password' => self::PASSWORD])->body);
    }

    public function testEveryResponseHasSecurityHeaders(): void
    {
        foreach ([$this->get('/'), $this->get('/missing'), $this->get('/home')] as $response) {
            self::assertStringContainsString("default-src 'self'", $response->headers['Content-Security-Policy']);
            self::assertSame('DENY', $response->headers['X-Frame-Options']);
        }
    }
}
