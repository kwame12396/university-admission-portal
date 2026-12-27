<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Config;
use App\Core\Db;
use App\Core\HttpException;
use App\Core\Mailer;
use App\Core\UserError;
use App\Domain\DocumentType;
use App\Domain\Qualification;
use App\Domain\Score;
use App\Domain\Status;
use App\Domain\User;

final class Applications
{
    public const MIN_RESULTS = 5;
    public const MAX_RESULTS = 12;
    public const MAX_DOCUMENTS = 10;

    /** One score per application: its six best results added up. */
    private const SCORES = '(SELECT application_id, SUM(points) AS score
        FROM (SELECT application_id, points, ROW_NUMBER() OVER (PARTITION BY application_id ORDER BY points DESC, id) AS position FROM results) best
        WHERE position <= ' . Score::SUBJECTS . ' GROUP BY application_id)';

    public function __construct(private readonly Db $db, private readonly Mailer $mailer, private readonly Config $config)
    {
    }

    public static function reference(mixed $id): string
    {
        return 'APP-' . str_pad(is_scalar($id) ? (string) $id : '', 5, '0', STR_PAD_LEFT);
    }

    /** @return array<string, mixed>|null */
    public function forUser(int $userId): ?array
    {
        return $this->db->one('SELECT a.*, p.name AS programme, p.faculty, p.is_open FROM applications a JOIN programmes p ON p.id = a.programme_id WHERE a.user_id = ?', [$userId]);
    }

    /**
     * For administrators. Drafts are private to the applicant, so they are never returned.
     *
     * @return array<string, mixed>
     */
    public function submitted(int $id): array
    {
        return $this->db->one(
            "SELECT a.*, p.name AS programme, p.faculty, p.min_points, p.seats, u.full_name, u.email, r.phone, r.date_of_birth, r.nationality, r.id_number, r.address
             FROM applications a JOIN programmes p ON p.id = a.programme_id JOIN users u ON u.id = a.user_id LEFT JOIN applicant_profiles r ON r.user_id = u.id
             WHERE a.id = ? AND a.status <> 'draft'",
            [$id],
        ) ?? throw HttpException::notFound('We could not find that application.');
    }

    /** @return list<array<string, mixed>> best first */
    public function results(int $id): array
    {
        return $this->db->all('SELECT * FROM results WHERE application_id = ? ORDER BY points DESC, subject', [$id]);
    }

    /** @return list<array<string, mixed>> */
    public function documents(int $id): array
    {
        return $this->db->all('SELECT * FROM documents WHERE application_id = ? ORDER BY type, id', [$id]);
    }

    /** @return list<array<string, mixed>> */
    public function history(int $id): array
    {
        return $this->db->all('SELECT h.*, u.full_name AS changed_by_name FROM status_history h LEFT JOIN users u ON u.id = h.changed_by WHERE h.application_id = ? ORDER BY h.id DESC', [$id]);
    }

    public function saveChoice(int $userId, int $programmeId, string $qualification, string $name): void
    {
        $this->db->transaction(function () use ($userId, $programmeId, $qualification, $name): void {
            // Someone asked to correct an application may keep its programme, even if that has closed since.
            $open = $this->db->one(
                'SELECT id FROM programmes WHERE id = ? AND (is_open = 1 OR id = (SELECT programme_id FROM applications WHERE user_id = ? AND submitted_at IS NOT NULL))',
                [$programmeId, $userId],
            );
            if ($open === null) {
                throw new UserError('That programme is not open for applications. Choose another one.');
            }
            $data = ['programme_id' => $programmeId, 'qualification' => $qualification, 'qualification_name' => $name];
            // The empty update makes this safe if the same person saves from two tabs at once.
            $this->db->run(
                'INSERT INTO applications (user_id, programme_id, qualification, qualification_name) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE user_id = user_id',
                [$userId, ...array_values($data)],
            );
            $application = $this->lockDraft($userId);
            if ($application['qualification'] !== $qualification) {
                // Subjects and grades belong to one qualification, so old results no longer make sense. Neither does the old certificate.
                $this->db->run('DELETE FROM results WHERE application_id = ?', [$application['id']]);
                $this->db->run("UPDATE documents SET type = 'other' WHERE application_id = ? AND type = 'certificate'", [$application['id']]);
            }
            $this->db->update('applications', (int) $application['id'], $data);
        });
    }

    /**
     * Checks rows of subject and grade, and works out the points. Points sent by the browser are never used.
     *
     * @param array<array-key, mixed> $rows
     * @return array{results: list<array{subject: string, grade: string, points: int}>, errors: array<string, string>}
     */
    public static function readResults(string $qualification, array $rows): array
    {
        $results = $errors = [];
        $subjects = Qualification::subjects($qualification);
        foreach (array_slice(array_values($rows), 0, self::MAX_RESULTS) as $i => $row) {
            $subject = is_array($row) && is_string($row['subject'] ?? null) ? $row['subject'] : '';
            $grade = is_array($row) && is_string($row['grade'] ?? null) ? $row['grade'] : '';
            $line = $i + 1;
            if ($subject === '' && $grade === '') {
                continue;
            }
            $points = Qualification::points($qualification, $grade);
            if (!in_array($subject, $subjects, true)) {
                $errors["subject-{$i}"] = "Row {$line}: choose a subject from the list.";
            } elseif ($points === null) {
                $errors["grade-{$i}"] = "Row {$line}: choose a grade for {$subject}.";
            } elseif (in_array($subject, array_column($results, 'subject'), true)) {
                $errors["subject-{$i}"] = "Row {$line}: {$subject} is listed twice.";
            } elseif (($clash = Qualification::clash($subject, array_column($results, 'subject'))) !== null) {
                $errors["subject-{$i}"] = "Row {$line}: {$subject} cannot be entered as well as {$clash}. Keep one.";
            } else {
                $results[] = ['subject' => $subject, 'grade' => $grade, 'points' => $points];
            }
        }

        return ['results' => $results, 'errors' => $errors];
    }

    /** @param list<array{subject: string, grade: string, points: int}> $results */
    public function saveResults(int $userId, string $qualification, array $results): void
    {
        $this->db->transaction(function () use ($userId, $qualification, $results): void {
            $application = $this->lockDraft($userId);
            if ($application['qualification'] !== $qualification) {
                throw new UserError('Your qualification was changed in another tab. Enter your results again.');
            }
            $this->db->run('DELETE FROM results WHERE application_id = ?', [$application['id']]);
            foreach ($results as $result) {
                $this->db->insert('results', ['application_id' => $application['id']] + $result);
            }
        });
    }

    /** @param array{stored_name: string, original_name: string, mime: string} $file */
    public function addDocument(int $userId, string $type, array $file): void
    {
        $this->db->transaction(function () use ($userId, $type, $file): void {
            $application = $this->lockDraft($userId);
            if ($this->db->int('SELECT COUNT(*) FROM documents WHERE application_id = ?', [$application['id']]) >= self::MAX_DOCUMENTS) {
                throw new UserError('You can upload up to ' . self::MAX_DOCUMENTS . ' documents. Remove one first.');
            }
            $this->db->insert('documents', ['application_id' => $application['id'], 'type' => $type] + $file);
        });
    }

    /** @return string the stored file to delete */
    public function removeDocument(int $userId, int $documentId): string
    {
        return $this->db->transaction(function () use ($userId, $documentId): string {
            $application = $this->lockDraft($userId);
            $document = $this->db->one('SELECT stored_name FROM documents WHERE id = ? AND application_id = ?', [$documentId, $application['id']]) ?? throw HttpException::notFound();
            $this->db->run('DELETE FROM documents WHERE id = ?', [$documentId]);

            return (string) $document['stored_name'];
        });
    }

    /**
     * What is left to do before submitting.
     *
     * @param array<string, mixed>|null $application
     * @return list<array{text: string, link: string}>
     */
    public function missing(int $userId, ?array $application): array
    {
        $missing = [];
        if ($this->db->one('SELECT user_id FROM applicant_profiles WHERE user_id = ?', [$userId]) === null) {
            $missing[] = ['text' => 'Fill in your personal details.', 'link' => '/profile'];
        }
        if ($application === null) {
            $missing[] = ['text' => 'Choose a programme and qualification.', 'link' => '/application'];

            return $missing;
        }
        if (!$application['is_open'] && $application['submitted_at'] === null) {
            $missing[] = ['text' => 'Choose another programme. This one has closed.', 'link' => '/application'];
        }
        $count = count($this->results((int) $application['id']));
        if ($count < self::MIN_RESULTS) {
            $missing[] = ['text' => 'Enter at least ' . self::MIN_RESULTS . " results. You have {$count}.", 'link' => '/application/results'];
        }
        $have = array_column($this->documents((int) $application['id']), 'type');
        $labels = DocumentType::labels((string) $application['qualification']);
        foreach (array_diff(DocumentType::REQUIRED, $have) as $type) {
            $missing[] = ['text' => "Upload your document: {$labels[$type]}.", 'link' => '/application/documents'];
        }

        return $missing;
    }

    public function submit(User $user): void
    {
        $this->db->transaction(function () use ($user): void {
            $id = (int) $this->lockDraft($user->id)['id'];
            if ($this->missing($user->id, $this->forUser($user->id)) !== []) {
                throw new UserError('Your application is not complete yet.');
            }
            // The first submission date is kept if the application was returned for corrections.
            $this->db->run("UPDATE applications SET status = 'pending', submitted_at = COALESCE(submitted_at, ?) WHERE id = ?", [date('Y-m-d H:i:s'), $id]);
            $this->db->insert('status_history', ['application_id' => $id, 'status' => 'pending', 'changed_by' => $user->id]);
        });
        $this->mailer->send($user->email, 'We have your application', "Hello {$user->name}\n\nYour application has been submitted. Sign in to follow it:\n" . $this->config->get('APP_URL'));
    }

    /** @param int $version the newest history entry on the administrator's page, so a decision is only ever made on what they have read */
    public function changeStatus(int $id, int $version, string $to, string $message, User $admin): void
    {
        $this->db->transaction(function () use ($id, $version, $to, $message, $admin): void {
            // The programme is locked first, so two people accepting at once cannot give away the same last seat.
            $programmeId = $this->db->int('SELECT programme_id FROM applications WHERE id = ?', [$id]);
            $programme = $this->db->one('SELECT * FROM programmes WHERE id = ? FOR UPDATE', [$programmeId]) ?? throw HttpException::notFound();
            $application = $this->db->one('SELECT * FROM applications WHERE id = ? FOR UPDATE', [$id]) ?? throw HttpException::notFound();
            if ($this->db->int('SELECT COALESCE(MAX(id), 0) FROM status_history WHERE application_id = ?', [$id]) !== $version) {
                throw new UserError('This application has changed since you opened it. Read it again, then decide.');
            }
            if (!isset(Status::next((string) $application['status'])[$to])) {
                throw new UserError('That change is not possible from here.');
            }
            if ($to === 'draft' && $message === '') {
                throw new UserError('Write a message that says what needs correcting.');
            }
            if ($to === 'accepted' && $programme['seats'] !== null) {
                $accepted = $this->db->int("SELECT COUNT(*) FROM applications WHERE programme_id = ? AND status = 'accepted'", [$programmeId]);
                if ($accepted >= (int) $programme['seats']) {
                    throw new UserError("{$programme['name']} has no seats left.");
                }
            }
            $this->db->update('applications', $id, ['status' => $to]);
            $this->db->insert('status_history', ['application_id' => $id, 'status' => $to, 'message' => $message, 'changed_by' => $admin->id]);
        });

        $person = $this->db->one('SELECT u.email, u.full_name FROM users u JOIN applications a ON a.user_id = u.id WHERE a.id = ?', [$id]);
        if ($person !== null) {
            $status = $to === 'draft' ? 'returned to you for corrections' : 'now ' . mb_strtolower(Status::LABELS[$to]);
            // The message itself is only shown after signing in.
            $this->mailer->send(
                (string) $person['email'],
                'Your application has been updated',
                "Hello {$person['full_name']}\n\nYour application " . self::reference($id) . " is {$status}. Sign in to see the details:\n" . $this->config->get('APP_URL'),
            );
        }
    }

    /**
     * Submitted applications for one programme, best score first. Equal scores share a position.
     *
     * @return list<array<string, mixed>>
     */
    public function ranking(int $programmeId): array
    {
        return $this->db->all(
            "SELECT a.id, IF(a.qualification = 'Other', a.qualification_name, a.qualification) AS qualification, a.status, a.submitted_at, u.full_name, COALESCE(s.score, 0) AS score,
                    RANK() OVER (ORDER BY COALESCE(s.score, 0) DESC) AS position
             FROM applications a JOIN users u ON u.id = a.user_id LEFT JOIN " . self::SCORES . " s ON s.application_id = a.id
             WHERE a.programme_id = ? AND a.status <> 'draft' ORDER BY position, a.submitted_at, a.id",
            [$programmeId],
        );
    }

    /**
     * @param array{q: string, status: string, programme: int} $filter
     * @return list<array<string, mixed>>
     */
    public function search(array $filter, int $limit = 0, int $offset = 0): array
    {
        [$where, $params] = self::where($filter);

        return $this->db->all(
            "SELECT a.id, a.status, IF(a.qualification = 'Other', a.qualification_name, a.qualification) AS qualification, a.submitted_at, u.full_name, u.email, p.name AS programme, p.faculty, COALESCE(s.score, 0) AS score
             FROM applications a JOIN users u ON u.id = a.user_id JOIN programmes p ON p.id = a.programme_id LEFT JOIN " . self::SCORES . " s ON s.application_id = a.id
             WHERE {$where} ORDER BY a.submitted_at DESC, a.id DESC" . ($limit > 0 ? " LIMIT {$limit} OFFSET {$offset}" : ''),
            $params,
        );
    }

    /** @param array{q: string, status: string, programme: int} $filter */
    public function count(array $filter): int
    {
        [$where, $params] = self::where($filter);

        return $this->db->int("SELECT COUNT(*) FROM applications a JOIN users u ON u.id = a.user_id WHERE {$where}", $params);
    }

    /**
     * @param array{q: string, status: string, programme: int} $filter
     * @return array{string, list<mixed>}
     */
    private static function where(array $filter): array
    {
        $where = ["a.status <> 'draft'"];
        $params = [];
        if ($filter['q'] !== '') {
            $like = '%' . addcslashes($filter['q'], '%_\\') . '%';
            $where[] = '(u.full_name LIKE ? OR u.email LIKE ?)';
            array_push($params, $like, $like);
        }
        if (isset(Status::LABELS[$filter['status']])) {
            $where[] = 'a.status = ?';
            $params[] = $filter['status'];
        }
        if ($filter['programme'] > 0) {
            $where[] = 'a.programme_id = ?';
            $params[] = $filter['programme'];
        }

        return [implode(' AND ', $where), $params];
    }

    /**
     * Identity details are part of what administrators decide on, so they are fixed once the application is submitted.
     *
     * @param array{phone: string, date_of_birth: string, nationality: string, id_number: string, address: string} $data
     * @return bool whether the identity details were saved too
     */
    public function saveProfile(int $userId, array $data): bool
    {
        return $this->db->transaction(function () use ($userId, $data): bool {
            $application = $this->db->one('SELECT status FROM applications WHERE user_id = ? FOR UPDATE', [$userId]);
            if ($application !== null && $application['status'] !== 'draft') {
                $this->db->run('UPDATE applicant_profiles SET phone = ?, address = ? WHERE user_id = ?', [$data['phone'], $data['address'], $userId]);

                return false;
            }
            $this->db->run(
                'INSERT INTO applicant_profiles (user_id, phone, date_of_birth, nationality, id_number, address) VALUES (?, ?, ?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE phone = VALUES(phone), date_of_birth = VALUES(date_of_birth), nationality = VALUES(nationality), id_number = VALUES(id_number), address = VALUES(address)',
                [$userId, $data['phone'], $data['date_of_birth'], $data['nationality'], $data['id_number'], $data['address']],
            );

            return true;
        });
    }

    /** @return array<string, mixed> */
    private function lockDraft(int $userId): array
    {
        $application = $this->db->one('SELECT * FROM applications WHERE user_id = ? FOR UPDATE', [$userId]);
        if ($application === null) {
            throw new UserError('Choose a programme and qualification first.');
        }
        if ($application['status'] !== 'draft') {
            throw new UserError('Your application has been submitted and can no longer be changed.');
        }

        return $application;
    }
}
