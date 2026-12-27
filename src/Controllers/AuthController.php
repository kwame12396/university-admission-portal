<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Db;
use App\Core\LoginThrottle;
use App\Core\PasswordPolicy;
use App\Core\Request;
use App\Core\Response;
use App\Core\UserError;
use App\Core\Validator;
use PDOException;

final class AuthController extends Controller
{
    public function start(Request $request): Response
    {
        return $this->app->render('start', 'Apply to university', [
            'open' => $this->app->db->int('SELECT COUNT(*) FROM programmes WHERE is_open = 1'),
        ]);
    }

    public function programmes(Request $request): Response
    {
        return $this->app->render('programmes', 'Programmes', ['groups' => $this->programmesByFaculty(true)]);
    }

    public function home(Request $request): Response
    {
        return Response::redirect($this->user()->isAdmin() ? '/admin' : '/overview');
    }

    public function signIn(Request $request): Response
    {
        return $this->app->auth->user() !== null ? Response::redirect('/home') : $this->app->render('auth/sign-in', 'Sign in');
    }

    public function login(Request $request): Response
    {
        try {
            $this->app->auth->login($request->text('email'), $request->secret('password'), $request->ip);
        } catch (UserError $e) {
            return $this->app->render('auth/sign-in', 'Sign in', ['errors' => ['email' => $e->getMessage()], 'old' => ['email' => $request->text('email')]], 422);
        }

        return Response::redirect('/home');
    }

    public function logout(Request $request): Response
    {
        $this->app->auth->logout();

        return Response::redirect('/');
    }

    public function register(Request $request): Response
    {
        return $this->app->render('auth/register', 'Create an account');
    }

    public function saveRegistration(Request $request): Response
    {
        $v = new Validator($request);
        $name = $v->personName('full_name', 'your full name, as it appears on your ID');
        $email = $v->email();
        $password = $v->newPassword();
        if ($v->ok()) {
            if (!(new LoginThrottle($this->app->db))->allowRegistration($request->ip)) {
                throw new UserError('Too many accounts have been created from this address. Try again in an hour.');
            }
            try {
                $id = $this->app->db->insert('users', ['email' => $email, 'password_hash' => PasswordPolicy::hash($password), 'full_name' => $name]);
                $this->app->auth->sendConfirmation($id);

                return $this->signInPage('Almost done. Open the link we have emailed you to confirm your address, then sign in.');
            } catch (PDOException $e) {
                if (!Db::isDuplicate($e)) {
                    throw $e;
                }
                $v->fail('email', 'That email already has an account. Sign in, or reset your password.');
            }
        }

        return $this->app->render('auth/register', 'Create an account', ['errors' => $v->errors, 'old' => $request->body], 422);
    }

    public function forgot(Request $request): Response
    {
        return $this->app->render('auth/forgot', 'Reset your password');
    }

    public function sendReset(Request $request): Response
    {
        $v = new Validator($request);
        $email = $v->email();
        if (!$v->ok()) {
            return $this->app->render('auth/forgot', 'Reset your password', ['errors' => $v->errors, 'old' => $request->body], 422);
        }
        $this->app->auth->requestReset($email);

        return $this->signInPage('If that email has an account, a reset link is on its way. It works for one hour. We send one email every five minutes at most.');
    }

    public function confirm(Request $request): Response
    {
        return $this->app->render('auth/confirm', 'Confirm your email address', ['token' => $request->queryText('token')]);
    }

    /** A button rather than the link itself, because some mail programs open every link to check it. */
    public function saveConfirm(Request $request): Response
    {
        if (!$this->app->auth->confirmEmail($request->text('token'))) {
            throw new UserError('That link has expired or was already used. Try signing in. If your email still needs confirming, we will send a new link.');
        }

        return $this->signInPage('Email address confirmed. You can sign in now.');
    }

    public function reset(Request $request): Response
    {
        return $this->resetPage($request->queryText('token'), []);
    }

    public function saveReset(Request $request): Response
    {
        $token = $request->text('token');
        $userId = $this->app->auth->userForToken($token);
        $v = new Validator($request);
        $password = $v->newPassword();
        if ($userId === null || !$v->ok()) {
            return $this->resetPage($token, $v->errors);
        }
        $this->app->auth->setPassword($userId, $password);

        return $this->signInPage('Password saved. Sign in with it now.');
    }

    public function account(Request $request): Response
    {
        return $this->app->render('auth/account', 'Your account');
    }

    public function changePassword(Request $request): Response
    {
        $v = new Validator($request);
        $new = $v->newPassword();
        if ($v->ok()) {
            try {
                $this->app->auth->changePassword($this->user(), $request->secret('current_password'), $new, $request->ip);

                return $this->done('/account', 'Password changed. Other devices have been signed out.');
            } catch (UserError $e) {
                $v->fail('current_password', $e->getMessage());
            }
        }

        return $this->app->render('auth/account', 'Your account', ['errors' => $v->errors], 422);
    }

    private function signInPage(string $message): Response
    {
        return $this->done('/sign-in', $message);
    }

    /** @param array<string, string> $errors */
    private function resetPage(string $token, array $errors): Response
    {
        $valid = $this->app->auth->userForToken($token) !== null;

        return $this->app->render('auth/reset', 'Choose a new password', ['token' => $token, 'valid' => $valid, 'errors' => $errors], $errors === [] && $valid ? 200 : 422);
    }
}
