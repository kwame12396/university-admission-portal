<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Core\UserError;
use App\Core\Validator;
use App\Domain\Score;
use App\Domain\Status;
use App\Services\Applications;

final class AdminController extends Controller
{
    private const PER_PAGE = 25;

    public function overview(Request $request): Response
    {
        $counts = array_column($this->app->db->all("SELECT status, COUNT(*) AS total FROM applications WHERE status <> 'draft' GROUP BY status"), 'total', 'status');

        return $this->app->render('admin/overview', 'Overview', [
            'counts' => $counts,
            'programmes' => $this->app->db->all(
                "SELECT p.id, p.name, p.seats, COUNT(*) AS total, SUM(a.status IN ('pending', 'review')) AS undecided, SUM(a.status = 'accepted') AS accepted
                 FROM programmes p JOIN applications a ON a.programme_id = p.id AND a.status <> 'draft' GROUP BY p.id, p.name, p.seats HAVING undecided > 0 ORDER BY undecided DESC, total DESC, p.name",
            ),
        ]);
    }

    public function applications(Request $request): Response
    {
        $filter = $this->filter($request);
        $total = $this->app->applications->count($filter);

        return $this->app->render('admin/applications', 'Applications', [
            'rows' => $this->app->applications->search($filter, self::PER_PAGE, ($request->page() - 1) * self::PER_PAGE),
            'filter' => $filter, 'total' => $total, 'page' => $request->page(), 'pages' => max(1, (int) ceil($total / self::PER_PAGE)),
            'groups' => $this->programmesByFaculty(false),
        ]);
    }

    public function export(Request $request): Response
    {
        $rows = array_map(static fn (array $row): array => [
            Applications::reference($row['id']), $row['full_name'], $row['email'], $row['programme'], $row['faculty'], $row['qualification'], $row['score'], Status::LABELS[$row['status']], $row['submitted_at'],
        ], $this->app->applications->search($this->filter($request)));

        return Response::csv('applications-' . date('Y-m-d') . '.csv', ['Reference', 'Name', 'Email', 'Programme', 'Faculty', 'Qualification', 'Score (of ' . Score::MAX . ')', 'Status', 'Submitted'], $rows);
    }

    public function application(Request $request, int $id): Response
    {
        return $this->applicationPage($id, [], []);
    }

    /**
     * @param array<string, string> $errors
     * @param array<array-key, mixed> $old
     */
    private function applicationPage(int $id, array $errors, array $old): Response
    {
        $application = $this->app->applications->submitted($id);
        $position = null;
        $ranking = $this->app->applications->ranking((int) $application['programme_id']);
        foreach ($ranking as $row) {
            if ($row['id'] === $id) {
                $position = (int) $row['position'];
            }
        }

        return $this->app->render('admin/application', (string) $application['full_name'], [
            'application' => $application, 'position' => $position, 'rankedTotal' => count($ranking),
            'results' => $this->app->applications->results($id), 'documents' => $this->app->applications->documents($id), 'history' => $this->app->applications->history($id),
            'errors' => $errors, 'old' => $old,
        ], $errors === [] ? 200 : 422);
    }

    public function changeStatus(Request $request, int $id): Response
    {
        $v = new Validator($request);
        $message = $v->text('message', 'a message', 2000, false);
        if (!$v->ok()) {
            return $this->applicationPage($id, $v->errors, $request->body);
        }
        $to = $request->text('to');
        try {
            $this->app->applications->changeStatus($id, $request->int('version'), $to, $message, $this->user());
        } catch (UserError $e) {
            // Shows the page as it is now, and keeps the message that was typed.
            return $this->applicationPage($id, ['message' => $e->getMessage()], $request->body);
        }

        return $this->done($to === 'draft' ? '/admin/applications' : "/admin/applications/{$id}", $to === 'draft'
            ? Applications::reference($id) . ' returned to the applicant.'
            : Applications::reference($id) . ' is now ' . mb_strtolower(Status::LABELS[$to]) . '. The applicant has been emailed.');
    }

    public function ranking(Request $request): Response
    {
        $id = (int) filter_var($request->queryText('programme'), FILTER_VALIDATE_INT);
        $programme = $this->app->db->one('SELECT * FROM programmes WHERE id = ?', [$id])
            ?? $this->app->db->one("SELECT p.* FROM programmes p JOIN applications a ON a.programme_id = p.id AND a.status <> 'draft' GROUP BY p.id ORDER BY COUNT(*) DESC, p.id LIMIT 1");

        return $this->app->render('admin/ranking', 'Ranking', [
            'programme' => $programme,
            'rows' => $programme === null ? [] : $this->app->applications->ranking((int) $programme['id']),
            'groups' => $this->programmesByFaculty(false),
        ]);
    }

    public function programmes(Request $request): Response
    {
        $groups = [];
        foreach ($this->app->db->all("SELECT p.*, (SELECT COUNT(*) FROM applications a WHERE a.programme_id = p.id AND a.status = 'accepted') AS accepted FROM programmes p ORDER BY p.faculty, p.name") as $row) {
            $groups[(string) $row['faculty']][] = $row;
        }

        return $this->app->render('admin/programmes', 'Programmes', ['groups' => $groups, 'openFaculty' => $request->queryText('faculty')]);
    }

    public function saveProgramme(Request $request, int $id): Response
    {
        $programme = $this->app->db->one('SELECT * FROM programmes WHERE id = ?', [$id]) ?? throw HttpException::notFound();
        $v = new Validator($request);
        $data = [
            'min_points' => $request->text('min_points') === '' ? null : $v->int('min_points', 'a minimum score', 0, Score::MAX),
            'seats' => $request->text('seats') === '' ? null : $v->int('seats', 'a number of seats', 0, 5000),
            'is_open' => $request->text('is_open') === '1' ? 1 : 0,
        ];
        if (!$v->ok()) {
            throw new UserError("{$programme['name']}: " . reset($v->errors));
        }
        $this->app->db->update('programmes', $id, $data);

        return $this->done('/admin/programmes?' . http_build_query(['faculty' => $programme['faculty']]), "{$programme['name']} saved.");
    }

    /** @return array{q: string, status: string, programme: int} */
    private function filter(Request $request): array
    {
        return ['q' => $request->queryText('q'), 'status' => $request->queryText('status'), 'programme' => (int) filter_var($request->queryText('programme'), FILTER_VALIDATE_INT)];
    }
}
