<?php

declare(strict_types=1);

namespace App;

use App\Controllers\AdminController;
use App\Controllers\ApplicantController;
use App\Controllers\AuthController;
use App\Core\Router;
use App\Domain\User;

/** Every URL in the app and who may use it. */
final class Routes
{
    public static function build(): Router
    {
        $r = new Router();
        $any = [];
        $applicant = [User::APPLICANT];
        $admin = [User::ADMIN];

        $r->add('GET', '/', [AuthController::class, 'start'], null);
        $r->add('GET', '/sign-in', [AuthController::class, 'signIn'], null);
        $r->add('POST', '/sign-in', [AuthController::class, 'login'], null);
        $r->add('POST', '/sign-out', [AuthController::class, 'logout'], $any);
        $r->add('GET', '/register', [AuthController::class, 'register'], null);
        $r->add('POST', '/register', [AuthController::class, 'saveRegistration'], null);
        $r->add('GET', '/forgot-password', [AuthController::class, 'forgot'], null);
        $r->add('POST', '/forgot-password', [AuthController::class, 'sendReset'], null);
        $r->add('GET', '/confirm-email', [AuthController::class, 'confirm'], null);
        $r->add('POST', '/confirm-email', [AuthController::class, 'saveConfirm'], null);
        $r->add('GET', '/reset-password', [AuthController::class, 'reset'], null);
        $r->add('POST', '/reset-password', [AuthController::class, 'saveReset'], null);
        $r->add('GET', '/programmes', [AuthController::class, 'programmes'], null);
        $r->add('GET', '/home', [AuthController::class, 'home'], $any);
        $r->add('GET', '/account', [AuthController::class, 'account'], $any);
        $r->add('POST', '/account', [AuthController::class, 'changePassword'], $any);

        $r->add('GET', '/overview', [ApplicantController::class, 'overview'], $applicant);
        $r->add('GET', '/profile', [ApplicantController::class, 'profile'], $applicant);
        $r->add('POST', '/profile', [ApplicantController::class, 'saveProfile'], $applicant);
        $r->add('GET', '/application', [ApplicantController::class, 'choice'], $applicant);
        $r->add('POST', '/application', [ApplicantController::class, 'saveChoice'], $applicant);
        $r->add('GET', '/application/results', [ApplicantController::class, 'results'], $applicant);
        $r->add('POST', '/application/results', [ApplicantController::class, 'saveResults'], $applicant);
        $r->add('GET', '/application/documents', [ApplicantController::class, 'documents'], $applicant);
        $r->add('POST', '/application/documents', [ApplicantController::class, 'addDocument'], $applicant);
        $r->add('POST', '/application/documents/{id}/remove', [ApplicantController::class, 'removeDocument'], $applicant);
        $r->add('GET', '/application/submit', [ApplicantController::class, 'check'], $applicant);
        $r->add('POST', '/application/submit', [ApplicantController::class, 'submit'], $applicant);
        $r->add('GET', '/documents/{id}', [ApplicantController::class, 'download'], $any);

        $r->add('GET', '/admin', [AdminController::class, 'overview'], $admin);
        $r->add('GET', '/admin/applications', [AdminController::class, 'applications'], $admin);
        $r->add('GET', '/admin/applications/export', [AdminController::class, 'export'], $admin);
        $r->add('GET', '/admin/applications/{id}', [AdminController::class, 'application'], $admin);
        $r->add('POST', '/admin/applications/{id}/status', [AdminController::class, 'changeStatus'], $admin);
        $r->add('GET', '/admin/ranking', [AdminController::class, 'ranking'], $admin);
        $r->add('GET', '/admin/programmes', [AdminController::class, 'programmes'], $admin);
        $r->add('POST', '/admin/programmes/{id}', [AdminController::class, 'saveProgramme'], $admin);

        return $r;
    }
}
