<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Core\UserError;
use App\Core\Validator;
use App\Domain\DocumentType;
use App\Domain\Qualification;
use App\Services\Applications;
use Throwable;

final class ApplicantController extends Controller
{
    public function overview(Request $request): Response
    {
        $application = $this->app->applications->forUser($this->user()->id);

        return $this->app->render('applicant/overview', 'Your application', [
            'application' => $application,
            'missing' => $this->app->applications->missing($this->user()->id, $application),
            'results' => $application === null ? [] : $this->app->applications->results((int) $application['id']),
            'documents' => $application === null ? [] : $this->app->applications->documents((int) $application['id']),
            'history' => $application === null ? [] : $this->app->applications->history((int) $application['id']),
        ]);
    }

    public function profile(Request $request): Response
    {
        return $this->profilePage([], []);
    }

    public function saveProfile(Request $request): Response
    {
        $v = new Validator($request);
        $fixed = $this->identityFixed();
        $data = [
            'phone' => $v->phone(),
            'date_of_birth' => $fixed ? '' : $v->date('date_of_birth', 'your date of birth'),
            'nationality' => $fixed ? '' : $v->text('nationality', 'your nationality', 60),
            'id_number' => $fixed ? '' : $v->text('id_number', 'your ID or passport number', 30),
            'address' => $v->text('address', 'your postal address', 300),
        ];
        if (!$fixed && ($data['date_of_birth'] > date('Y-m-d', (int) strtotime('-14 years')) || $data['date_of_birth'] < '1920-01-01')) {
            $v->fail('date_of_birth', 'Check your date of birth. Applicants must be at least 14.');
        }
        if (!$v->ok()) {
            return $this->profilePage($v->errors, $request->body);
        }
        // An administrator may have returned the application since the page was opened. Nothing blank is ever saved.
        if ($fixed && !$this->identityFixed()) {
            throw new UserError('Your application was returned to you. Check all your details, then save them again.');
        }
        $all = $this->app->applications->saveProfile($this->user()->id, $data);

        return $this->done('/overview', $all ? 'Personal details saved.' : 'Phone number and address saved.');
    }

    private function identityFixed(): bool
    {
        return ($this->app->applications->forUser($this->user()->id)['status'] ?? 'draft') !== 'draft';
    }

    public function choice(Request $request): Response
    {
        return $this->choicePage([], []);
    }

    public function saveChoice(Request $request): Response
    {
        $v = new Validator($request);
        $qualification = $v->choice('qualification', 'your qualification', array_keys(Qualification::LABELS));
        $name = $v->text('qualification_name', 'the name of your qualification', 100, $qualification === 'Other');
        $programme = $request->int('programme_id');
        if ($programme === 0) {
            $v->fail('programme_id', 'Choose a programme.');
        }
        if (!$v->ok()) {
            return $this->choicePage($v->errors, $request->body);
        }
        $this->app->applications->saveChoice($this->user()->id, $programme, $qualification, $qualification === 'Other' ? $name : '');

        return $this->done('/application/results', 'Programme saved. Now enter your results.');
    }

    public function results(Request $request): Response
    {
        $application = $this->draft();

        return $this->resultsPage($application, $this->app->applications->results((int) $application['id']), []);
    }

    public function saveResults(Request $request): Response
    {
        $application = $this->draft();
        $rows = $request->body['results'] ?? [];
        $rows = is_array($rows) ? $rows : [];
        $qualification = (string) $application['qualification'];
        ['results' => $results, 'errors' => $errors] = Applications::readResults($qualification, $rows);
        if ($errors !== []) {
            return $this->resultsPage($application, array_values($rows), $errors);
        }
        $this->app->applications->saveResults($this->user()->id, $qualification, $results);

        return count($results) < Applications::MIN_RESULTS
            ? $this->done('/application/results', 'Saved. You need at least ' . Applications::MIN_RESULTS . ' results before you can submit.')
            : $this->done('/application/documents', 'Results saved. Now add your documents.');
    }

    public function documents(Request $request): Response
    {
        return $this->documentsPage([], []);
    }

    public function addDocument(Request $request): Response
    {
        $application = $this->draft();
        $labels = DocumentType::labels((string) $application['qualification']);
        $v = new Validator($request);
        $type = $v->choice('type', 'what this document is', array_keys($labels));
        $file = $request->file('document');
        if ($file === null) {
            $v->fail('document', 'Choose a file.');
        }
        if (!$v->ok() || $file === null) {
            return $this->documentsPage($v->errors, $request->body);
        }
        try {
            $stored = $this->app->uploads->store($file);
        } catch (UserError $e) {
            return $this->documentsPage(['document' => $e->getMessage()], $request->body);
        }
        try {
            $this->app->applications->addDocument($this->user()->id, $type, $stored);
        } catch (Throwable $e) {
            $this->app->uploads->delete($stored['stored_name']);
            throw $e;
        }

        return $this->done('/application/documents', "{$labels[$type]} uploaded.");
    }

    public function removeDocument(Request $request, int $id): Response
    {
        $this->app->uploads->delete($this->app->applications->removeDocument($this->user()->id, $id));

        return $this->done('/application/documents', 'Document removed.');
    }

    public function check(Request $request): Response
    {
        $application = $this->draft();
        $id = (int) $application['id'];

        return $this->app->render('applicant/check', 'Check and submit', [
            'application' => $application,
            'missing' => $this->app->applications->missing($this->user()->id, $application),
            'results' => $this->app->applications->results($id),
            'documents' => $this->app->applications->documents($id),
        ]);
    }

    public function submit(Request $request): Response
    {
        $this->app->applications->submit($this->user());

        return $this->done('/overview', 'Application submitted. We have emailed you a confirmation.');
    }

    public function download(Request $request, int $id): Response
    {
        $document = $this->app->db->one('SELECT d.*, a.user_id, a.status FROM documents d JOIN applications a ON a.id = d.application_id WHERE d.id = ?', [$id]);
        $user = $this->user();
        // Administrators can open documents only after the application is submitted.
        $allowed = $document !== null && ($user->isAdmin() ? $document['status'] !== 'draft' : $document['user_id'] === $user->id);
        if ($document === null || !$allowed) {
            throw HttpException::notFound('We could not find that document.');
        }

        return Response::download($this->app->uploads->path((string) $document['stored_name']), (string) $document['original_name'], (string) $document['mime']);
    }

    /** @return array<string, mixed> */
    private function draft(): array
    {
        $application = $this->app->applications->forUser($this->user()->id) ?? throw new UserError('Choose a programme and qualification first.');
        if ($application['status'] !== 'draft') {
            throw new UserError('Your application has been submitted and can no longer be changed.');
        }

        return $application;
    }

    /**
     * @param array<string, string> $errors
     * @param array<array-key, mixed> $old
     */
    private function profilePage(array $errors, array $old): Response
    {
        $profile = $this->app->db->one('SELECT * FROM applicant_profiles WHERE user_id = ?', [$this->user()->id]);

        return $this->app->render('applicant/profile', 'Personal details', ['profile' => $profile, 'fixed' => $this->identityFixed(), 'errors' => $errors, 'old' => $old], $errors === [] ? 200 : 422);
    }

    /**
     * @param array<string, string> $errors
     * @param array<array-key, mixed> $old
     */
    private function choicePage(array $errors, array $old): Response
    {
        $application = $this->app->applications->forUser($this->user()->id);
        if ($application !== null && $application['status'] !== 'draft') {
            throw new UserError('Your application has been submitted and can no longer be changed.');
        }

        $groups = $this->programmesByFaculty(true);
        if ($application !== null && $application['submitted_at'] !== null) {
            $groups[(string) $application['faculty']][(int) $application['programme_id']] = (string) $application['programme'];
        }

        return $this->app->render('applicant/choice', 'Programme and qualification', [
            'application' => $application, 'groups' => $groups, 'errors' => $errors, 'old' => $old,
        ], $errors === [] ? 200 : 422);
    }

    /**
     * @param array<string, mixed> $application
     * @param list<mixed> $rows
     * @param array<string, string> $errors
     */
    private function resultsPage(array $application, array $rows, array $errors): Response
    {
        return $this->app->render('applicant/results', 'Your results', ['application' => $application, 'rows' => $rows, 'errors' => $errors], $errors === [] ? 200 : 422);
    }

    /**
     * @param array<string, string> $errors
     * @param array<array-key, mixed> $old
     */
    private function documentsPage(array $errors, array $old): Response
    {
        $application = $this->draft();

        return $this->app->render('applicant/documents', 'Your documents', [
            'application' => $application, 'documents' => $this->app->applications->documents((int) $application['id']), 'errors' => $errors, 'old' => $old,
        ], $errors === [] ? 200 : 422);
    }
}
