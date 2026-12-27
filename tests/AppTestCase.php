<?php

declare(strict_types=1);

namespace Tests;

use App\App;
use App\Core\Config;
use App\Core\Db;
use App\Core\PasswordPolicy;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Domain\Qualification;
use App\Domain\User;
use PHPUnit\Framework\TestCase;

/** Sends requests through the whole app. Each test runs in a transaction that is undone afterwards. */
abstract class AppTestCase extends TestCase
{
    protected const PASSWORD = 'quiet river stone';
    protected const PDF = "%PDF-1.4\n1 0 obj\n<<>>\nendobj\n%%EOF";

    protected Db $db;
    protected Config $config;
    /** @var array<array-key, mixed> */
    protected array $session = [];
    private int $sequence = 0;

    protected function setUp(): void
    {
        /** @var Db $db */
        $db = $GLOBALS['test_db'];
        /** @var Config $config */
        $config = $GLOBALS['test_config'];
        $this->db = $db;
        $this->config = $config;
        $this->session = [];
        $this->db->pdo->beginTransaction();
        array_map(unlink(...), $this->mailFiles());
    }

    protected function tearDown(): void
    {
        if ($this->db->pdo->inTransaction()) {
            $this->db->pdo->rollBack();
        }
    }

    protected function app(): App
    {
        return new App($this->config, $this->db, new Session($this->session), dirname(__DIR__));
    }

    /** @param array<string, string> $query */
    protected function get(string $path, array $query = []): Response
    {
        return $this->app()->handle(new Request('GET', $path, $query, [], [], '10.0.0.1'));
    }

    /**
     * @param array<string, mixed> $body
     * @param array<string, mixed> $files
     */
    protected function post(string $path, array $body = [], array $files = [], string $ip = '10.0.0.1'): Response
    {
        $token = (new Session($this->session))->csrf();

        return $this->app()->handle(new Request('POST', $path, [], $body + ['_csrf' => $token], $files, $ip));
    }

    protected function signIn(int $userId): void
    {
        $this->session = ['user_id' => $userId, 'session_version' => $this->db->int('SELECT session_version FROM users WHERE id = ?', [$userId])];
    }

    protected function flash(): string
    {
        $flash = $this->session['_flash'] ?? null;

        return is_array($flash) ? (string) $flash['message'] : '';
    }

    protected function assertRedirect(string $path, Response $response): void
    {
        self::assertSame(303, $response->status, strip_tags($response->body));
        self::assertSame($path, $response->headers['Location']);
    }

    /** @return list<string> */
    protected function mailFiles(): array
    {
        return glob($this->config->get('STORAGE_PATH') . '/mail/*.txt') ?: [];
    }

    protected function user(string $role = User::APPLICANT, string $name = 'Test Person'): int
    {
        $this->sequence++;

        return $this->db->insert('users', ['email' => "person{$this->sequence}@example.com", 'password_hash' => PasswordPolicy::hash(self::PASSWORD), 'role' => $role, 'full_name' => $name, 'status' => 'active']);
    }

    protected function programme(string $name = 'BSc Computer Science'): int
    {
        return $this->db->int('SELECT id FROM programmes WHERE name = ?', [$name]);
    }

    /**
     * @param list<string> $grades
     * @return array{id: int, user_id: int}
     */
    protected function application(string $status = 'pending', array $grades = ['A', 'B', 'B', 'C', 'C', 'D'], string $qualification = 'BGCSE', string $name = 'Test Person'): array
    {
        $userId = $this->user(User::APPLICANT, $name);
        $this->db->run('INSERT INTO applicant_profiles VALUES (?, ?, ?, ?, ?, ?)', [$userId, '71000000', '2008-01-01', 'Motswana', '123456789', 'Gaborone']);
        $id = $this->db->insert('applications', [
            'user_id' => $userId, 'programme_id' => $this->programme(), 'qualification' => $qualification, 'status' => $status, 'submitted_at' => $status === 'draft' ? null : date('Y-m-d H:i:s'),
        ]);
        foreach ($grades as $i => $grade) {
            $this->db->insert('results', ['application_id' => $id, 'subject' => Qualification::subjects($qualification)[$i], 'grade' => $grade, 'points' => Qualification::points($qualification, $grade)]);
        }

        return ['id' => $id, 'user_id' => $userId];
    }

    /** @return array{name: string, tmp_name: string, size: int, error: int} */
    protected function upload(string $name, string $contents = self::PDF): array
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'up');
        file_put_contents($path, $contents);

        return ['name' => $name, 'tmp_name' => $path, 'size' => strlen($contents), 'error' => UPLOAD_ERR_OK];
    }
}
