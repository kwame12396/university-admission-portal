<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domain\User;
use Tests\AppTestCase;

final class ApplicationTest extends AppTestCase
{
    private const PROFILE = ['phone' => '+267 71 000 000', 'date_of_birth' => '2008-05-01', 'nationality' => 'Motswana', 'id_number' => '123456789', 'address' => 'Gaborone'];

    /**
     * @param list<string> $grades
     * @return array<int, array{subject: string, grade: string}>
     */
    private static function rows(array $grades): array
    {
        $subjects = ['English Language', 'Setswana', 'Mathematics', 'Physics', 'Chemistry', 'Biology', 'History'];

        return array_map(static fn (string $grade, int $i): array => ['subject' => $subjects[$i], 'grade' => $grade], $grades, array_keys($grades));
    }

    public function testRegistersAppliesAndSubmits(): void
    {
        $account = ['full_name' => 'Ame Kgosi', 'email' => 'ame@example.com', 'password' => 'green kettle moon', 'password_confirm' => 'green kettle moon'];
        $this->assertRedirect('/sign-in', $this->post('/register', $account));
        self::assertSame(422, $this->post('/register', $account)->status);
        $signIn = ['email' => 'ame@example.com', 'password' => 'green kettle moon'];
        self::assertStringContainsString('Confirm your email', $this->post('/sign-in', $signIn)->body);
        preg_match('/confirm-email\?token=([0-9a-f]{64})/', (string) file_get_contents($this->mailFiles()[0]), $match);
        $this->post('/confirm-email', ['token' => $match[1] ?? '']);
        $this->assertRedirect('/home', $this->post('/sign-in', $signIn));
        $this->assertRedirect('/overview', $this->get('/home'));

        $this->assertRedirect('/overview', $this->post('/profile', self::PROFILE));
        $this->assertRedirect('/application/results', $this->post('/application', ['programme_id' => (string) $this->programme(), 'qualification' => 'BGCSE']));
        $this->assertRedirect('/application/documents', $this->post('/application/results', ['results' => self::rows(['A*', 'A', 'B', 'C', 'C', 'D', 'U'])]));
        $this->post('/application/submit');
        self::assertStringContainsString('not complete', $this->flash());

        foreach (['id', 'certificate'] as $type) {
            $this->assertRedirect('/application/documents', $this->post('/application/documents', ['type' => $type], ['document' => $this->upload("{$type}.pdf")]));
        }
        self::assertStringContainsString('Submit application', $this->get('/application/submit')->body);
        $this->assertRedirect('/overview', $this->post('/application/submit'));

        $row = $this->db->one("SELECT a.* FROM applications a JOIN users u ON u.id = a.user_id WHERE u.email = 'ame@example.com'") ?? [];
        self::assertSame('pending', $row['status']);
        self::assertSame(35, (int) $this->app()->applications->ranking($this->programme())[0]['score']);
        self::assertCount(2, $this->mailFiles());
    }

    public function testNothingChangesAfterSubmitting(): void
    {
        $a = $this->application('pending');
        $this->signIn($a['user_id']);

        $this->post('/application', ['programme_id' => (string) $this->programme('BA French'), 'qualification' => 'IB']);
        $this->post('/application/results', ['results' => self::rows(['A*', 'A*', 'A*', 'A*', 'A*', 'A*'])]);
        $this->post('/application/documents', ['type' => 'id'], ['document' => $this->upload('id.pdf')]);
        $this->post('/application/submit');

        self::assertStringContainsString('can no longer be changed', $this->flash());
        self::assertSame($this->programme(), $this->db->int('SELECT programme_id FROM applications WHERE id = ?', [$a['id']]));
        self::assertSame(33, (int) $this->app()->applications->ranking($this->programme())[0]['score']);
        self::assertSame(0, $this->db->int('SELECT COUNT(*) FROM documents'));
    }

    public function testChangingQualificationClearsOldResults(): void
    {
        $a = $this->application('draft');
        $this->signIn($a['user_id']);
        $programme = ['programme_id' => (string) $this->programme()];

        $this->post('/application', $programme + ['qualification' => 'BGCSE']);
        self::assertSame(6, $this->db->int('SELECT COUNT(*) FROM results'));
        $this->post('/application', $programme + ['qualification' => 'IB']);
        self::assertSame(0, $this->db->int('SELECT COUNT(*) FROM results'));
        self::assertStringContainsString('Visual Arts', $this->get('/application/results')->body);
    }

    public function testClosedAndUnknownProgrammesAreRefused(): void
    {
        $this->signIn($this->user());
        $this->db->update('programmes', $this->programme(), ['is_open' => 0]);
        foreach ([$this->programme(), 999999] as $id) {
            $this->post('/application', ['programme_id' => (string) $id, 'qualification' => 'BGCSE']);
            self::assertStringContainsString('not open', $this->flash());
        }
        self::assertSame(0, $this->db->int('SELECT COUNT(*) FROM applications'));
    }

    public function testBadResultsKeepWhatWasTyped(): void
    {
        $this->signIn($this->application('draft', [])['user_id']);
        $response = $this->post('/application/results', ['results' => [['subject' => 'Physics', 'grade' => 'A'], ['subject' => 'Physics', 'grade' => 'B']]]);

        self::assertSame(422, $response->status);
        self::assertStringContainsString('Physics is listed twice', $response->body);
        self::assertStringContainsString('<option selected>Physics</option>', $response->body);
        self::assertSame(0, $this->db->int('SELECT COUNT(*) FROM results'));
    }

    public function testDocumentsAreCheckedPrivateAndRemovable(): void
    {
        $owner = $this->application('draft');
        $this->signIn($owner['user_id']);
        self::assertSame(422, $this->post('/application/documents', ['type' => 'id'], ['document' => $this->upload('id.pdf', '<?php echo 1;')])->status);
        $this->post('/application/documents', ['type' => 'id'], ['document' => $this->upload('My ID.pdf')]);
        $document = $this->db->one('SELECT * FROM documents') ?? [];
        $path = $this->config->get('STORAGE_PATH') . '/uploads/' . $document['stored_name'];
        self::assertFileExists($path);
        self::assertSame(200, $this->get("/documents/{$document['id']}")->status);

        $admin = $this->user(User::ADMIN);
        $other = $this->application('draft');
        foreach ([$other['user_id'], $admin] as $userId) {
            $this->signIn($userId);
            self::assertSame(404, $this->get("/documents/{$document['id']}")->status);
        }
        $this->signIn($other['user_id']);
        self::assertSame(404, $this->post("/application/documents/{$document['id']}/remove")->status);
        self::assertFileExists($path);

        // Administrators can open it once the application is submitted.
        $this->db->update('applications', $owner['id'], ['status' => 'pending']);
        $this->signIn($admin);
        self::assertSame(200, $this->get("/documents/{$document['id']}")->status);

        $this->db->update('applications', $owner['id'], ['status' => 'draft']);
        $this->signIn($owner['user_id']);
        $this->post("/application/documents/{$document['id']}/remove");
        self::assertFileDoesNotExist($path);
    }

    public function testApplicantsCannotOpenAdminPages(): void
    {
        $this->signIn($this->application()['user_id']);
        foreach (['/admin', '/admin/applications', '/admin/ranking', '/admin/programmes', '/admin/applications/export'] as $path) {
            self::assertSame(403, $this->get($path)->status, $path);
        }
    }

    public function testImpossibleBirthDatesAreRefused(): void
    {
        $this->signIn($this->user());
        self::assertSame(422, $this->post('/profile', ['date_of_birth' => date('Y-m-d')] + self::PROFILE)->status);
        self::assertSame(422, $this->post('/profile', ['date_of_birth' => '2008-02-31'] + self::PROFILE)->status);
    }

    public function testEveryApplicantPageOpens(): void
    {
        $this->signIn($this->application('draft')['user_id']);
        foreach (['/', '/programmes', '/overview', '/profile', '/application', '/application/results', '/application/documents', '/application/submit', '/account'] as $path) {
            self::assertSame(200, $this->get($path)->status, $path);
        }
    }
}
