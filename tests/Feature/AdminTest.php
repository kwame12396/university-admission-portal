<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domain\Score;
use App\Domain\User;
use App\Services\Setup;
use Tests\AppTestCase;

final class AdminTest extends AppTestCase
{
    private int $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = $this->user(User::ADMIN, 'Admin Person');
        $this->signIn($this->admin);
    }

    private function statusOf(int $id): string
    {
        return (string) ($this->db->one('SELECT status FROM applications WHERE id = ?', [$id])['status'] ?? '');
    }

    private function move(int $id, string $to, string $message = ''): string
    {
        return $this->post("/admin/applications/{$id}/status", ['version' => (string) $this->db->int('SELECT COALESCE(MAX(id), 0) FROM status_history WHERE application_id = ?', [$id]), 'to' => $to, 'message' => $message])->body;
    }

    public function testRankingOrdersByScoreAndSharesPositions(): void
    {
        $this->application('pending', ['C', 'C', 'C', 'C', 'C', 'C'], 'BGCSE', 'Third');
        $this->application('pending', ['A', 'A', 'A', 'A', 'A', 'A'], 'BGCSE', 'First');
        $this->application('review', ['6', '6', '6', '6', '6', '6'], 'IB', 'Also first');
        $this->application('draft', ['A*', 'A*', 'A*', 'A*', 'A*', 'A*'], 'BGCSE', 'Hidden draft');

        $rows = $this->app()->applications->ranking($this->programme());
        self::assertSame(['First', 'Also first', 'Third'], array_column($rows, 'full_name'));
        self::assertSame([1, 1, 3], array_map(intval(...), array_column($rows, 'position')));
        self::assertStringNotContainsString('Hidden draft', $this->get('/admin/ranking', ['programme' => (string) $this->programme()])->body);
    }

    public function testDatabaseScoreAgreesWithTheScoreShown(): void
    {
        mt_srand(11);
        $grades = ['A*', 'A', 'B', 'C', 'D', 'E', 'F', 'G', 'U'];
        for ($i = 0; $i < 25; $i++) {
            $this->application('pending', array_map(static fn (): string => $grades[mt_rand(0, 8)], range(1, mt_rand(1, 12))));
        }
        foreach ($this->app()->applications->ranking($this->programme()) as $row) {
            self::assertSame(Score::total($this->app()->applications->results((int) $row['id'])), (int) $row['score']);
        }
    }

    public function testReviewAcceptAndReopen(): void
    {
        $id = $this->application()['id'];
        $this->move($id, 'accepted');
        self::assertSame('pending', $this->statusOf($id));

        $this->move($id, 'review');
        $this->move($id, 'accepted', 'Well done');
        self::assertSame('accepted', $this->statusOf($id));
        self::assertCount(2, $this->mailFiles());
        self::assertStringContainsString('Well done', $this->get("/admin/applications/{$id}")->body);

        $this->move($id, 'review');
        self::assertSame('review', $this->statusOf($id));
        self::assertSame(3, $this->db->int('SELECT COUNT(*) FROM status_history WHERE changed_by = ?', [$this->admin]));
    }

    public function testAnOutOfDatePageCannotUndoADecision(): void
    {
        $id = $this->application('review')['id'];
        $this->move($id, 'draft', 'Fix your ID');
        $this->db->update('applications', $id, ['status' => 'review']);
        // The page was opened before the applicant changed anything, so it still has the old version.
        $body = $this->post("/admin/applications/{$id}/status", ['version' => '0', 'to' => 'accepted', 'message' => 'My typed message'])->body;

        self::assertStringContainsString('has changed since', $body);
        self::assertStringContainsString('My typed message', $body);
        self::assertSame('review', $this->statusOf($id));
    }

    public function testReturningNeedsAMessageAndLetsTheApplicantEdit(): void
    {
        $a = $this->application();
        self::assertStringContainsString('Write a message', $this->move($a['id'], 'draft'));
        $this->move($a['id'], 'draft', 'Your ID photo is blurred');
        self::assertSame(404, $this->get("/admin/applications/{$a['id']}")->status);

        $this->signIn($a['user_id']);
        self::assertStringContainsString('Your ID photo is blurred', $this->get('/overview')->body);
        self::assertSame(200, $this->get('/application/documents')->status);
    }

    public function testSeatsCannotBeOverfilled(): void
    {
        $this->post("/admin/programmes/{$this->programme()}", ['min_points' => '30', 'seats' => '1', 'is_open' => '1']);
        $first = $this->application('review')['id'];
        $second = $this->application('review')['id'];
        $this->move($first, 'accepted');

        self::assertStringContainsString('no seats left', $this->move($second, 'accepted'));
        self::assertSame('review', $this->statusOf($second));
    }

    public function testProgrammeLimitsAreChecked(): void
    {
        $this->post("/admin/programmes/{$this->programme()}", ['min_points' => '49', 'seats' => '']);
        self::assertStringContainsString('between 0 and 48', $this->flash());
        $this->post("/admin/programmes/{$this->programme()}", ['min_points' => '', 'seats' => '']);
        self::assertSame(0, $this->db->int('SELECT is_open FROM programmes WHERE id = ?', [$this->programme()]));
    }

    public function testSearchAndExportUseTheSameFilters(): void
    {
        $this->application('pending', ['A'], 'BGCSE', '=cmd()');
        $this->application('rejected', ['A'], 'BGCSE', 'Someone Else');
        $this->application('draft', ['A'], 'BGCSE', 'Draft Person');

        self::assertStringContainsString('2 applications', $this->get('/admin/applications')->body);
        self::assertStringContainsString('0 applications', $this->get('/admin/applications', ['q' => '%'])->body);
        $csv = $this->get('/admin/applications/export', ['status' => 'pending'])->body;
        self::assertStringContainsString("'=cmd()", $csv);
        self::assertStringNotContainsString('Someone Else', $csv);
        self::assertStringNotContainsString('Draft Person', $csv);
    }

    public function testNamesAreShownAsText(): void
    {
        $id = $this->application('pending', ['A'], 'BGCSE', '<script>alert(1)</script>')['id'];
        foreach (["/admin/applications/{$id}", '/admin/applications', '/admin/ranking'] as $path) {
            self::assertStringNotContainsString('<script>alert', $this->get($path)->body, $path);
        }
    }

    public function testEveryAdminPageOpensWithDemoData(): void
    {
        $this->db->run('DELETE FROM users');
        (new Setup($this->db))->addDemo(self::PASSWORD, static fn (string $name): array => ['stored_name' => bin2hex(random_bytes(8)) . '.pdf', 'original_name' => $name, 'mime' => 'application/pdf']);
        $this->session = [];
        $this->assertRedirect('/home', $this->post('/sign-in', ['email' => 'admin@example.com', 'password' => self::PASSWORD]));
        $this->assertRedirect('/admin', $this->get('/home'));
        foreach (['/admin', '/admin/applications', '/admin/ranking', '/admin/programmes', '/admin/applications/export', '/account'] as $path) {
            self::assertSame(200, $this->get($path)->status, $path);
        }
    }
}
