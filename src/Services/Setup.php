<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Db;
use App\Core\PasswordPolicy;
use App\Domain\Catalogue;
use App\Domain\Qualification;
use App\Domain\User;

/** Fills a new database: the programme list always, and invented applicants for trying it out locally. */
final class Setup
{
    /** Name, qualification, grades and how far the application has got. */
    private const APPLICANTS = [
        ['Amantle Dube', 'BGCSE', ['A*', 'A', 'A', 'B', 'B', 'C', 'D'], 'review'],
        ['Kabo Molefe', 'BGCSE', ['A', 'A', 'B', 'B', 'C', 'C'], 'pending'],
        ['Tumelo Ntsima', 'IGCSE', ['A*', 'A*', 'A', 'A', 'B', 'B'], 'accepted'],
        ['Boitumelo Phiri', 'IB', ['7', '6', '6', '5', '5', '4'], 'pending'],
        ['Onalenna Moyo', 'Matric', ['6', '6', '5', '5', '4', '4', '3'], 'pending'],
        ['Refilwe Sento', 'BGCSE', ['C', 'C', 'C', 'D', 'D', 'E'], 'rejected'],
        ['Lorato Seabe', 'BGCSE', ['B', 'B', 'C'], 'draft'],
    ];

    public function __construct(private readonly Db $db)
    {
    }

    public function addProgrammes(): void
    {
        $this->db->transaction(function (): void {
            foreach (Catalogue::PROGRAMMES as $faculty => $names) {
                foreach ($names as $name) {
                    $this->db->insert('programmes', ['faculty' => $faculty, 'name' => $name]);
                }
            }
        });
    }

    /** @param callable(string, string): array{stored_name: string, original_name: string, mime: string} $makeFile */
    public function addDemo(string $password, callable $makeFile): void
    {
        $this->db->transaction(function () use ($password, $makeFile): void {
            $hash = PasswordPolicy::hash($password);
            $admin = $this->db->insert('users', ['email' => 'admin@example.com', 'password_hash' => $hash, 'full_name' => 'Naledi Mokone', 'role' => User::ADMIN, 'status' => 'active']);
            $programme = $this->db->int("SELECT id FROM programmes WHERE name = 'BSc Computer Science'");
            $this->db->update('programmes', $programme, ['min_points' => 30, 'seats' => 2]);

            foreach (self::APPLICANTS as $i => [$name, $qualification, $grades, $status]) {
                $number = $i + 1;
                $user = $this->db->insert('users', ['email' => $status === 'draft' ? 'draft@example.com' : ($i === 0 ? 'applicant@example.com' : "applicant{$number}@example.com"), 'password_hash' => $hash, 'full_name' => $name, 'status' => 'active']);
                $this->db->run('INSERT INTO applicant_profiles VALUES (?, ?, ?, ?, ?, ?)', [$user, "+267 7100 000{$number}", "2008-0{$number}-14", 'Motswana', "00000000{$number}", "Plot {$number}, Gaborone"]);
                $submitted = date('Y-m-d H:i:s', (int) strtotime("-{$number} days 10:00"));
                $id = $this->db->insert('applications', ['user_id' => $user, 'programme_id' => $programme, 'qualification' => $qualification, 'status' => $status, 'submitted_at' => $status === 'draft' ? null : $submitted]);
                $subjects = [];
                foreach (Qualification::subjects($qualification) as $subject) {
                    if (Qualification::clash($subject, $subjects) === null) {
                        $subjects[] = $subject;
                    }
                }
                foreach ($grades as $n => $grade) {
                    $this->db->insert('results', ['application_id' => $id, 'subject' => $subjects[$n], 'grade' => $grade, 'points' => (int) Qualification::points($qualification, $grade)]);
                }
                if ($status === 'draft') {
                    continue;
                }
                foreach (['id' => 'ID.pdf', 'certificate' => 'Certificate.pdf'] as $type => $file) {
                    $this->db->insert('documents', ['application_id' => $id, 'type' => $type] + $makeFile($file, "{$name}: example {$type} document"));
                }
                $steps = ['pending' => ['pending'], 'review' => ['pending', 'review'], 'accepted' => ['pending', 'review', 'accepted'], 'rejected' => ['pending', 'review', 'rejected']][$status];
                foreach ($steps as $hour => $step) {
                    $this->db->insert('status_history', [
                        'application_id' => $id, 'status' => $step, 'changed_by' => $step === 'pending' ? $user : $admin, 'created_at' => date('Y-m-d H:i:s', (int) strtotime($submitted) + $hour * 7200),
                        'message' => ['accepted' => 'Congratulations. Registration details will follow.', 'rejected' => 'Your score is below the minimum for this programme.'][$step] ?? '',
                    ]);
                }
            }
        });
    }
}
