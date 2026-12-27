<?php

declare(strict_types=1);

namespace App;

use App\Core\Config;
use App\Core\Db;
use App\Core\Form;
use App\Core\HttpException;
use App\Core\Mailer;
use App\Core\Request;
use App\Core\Response;
use App\Core\Router;
use App\Core\Session;
use App\Core\Uploads;
use App\Core\Url;
use App\Core\UserError;
use App\Core\View;
use App\Services\Applications;
use App\Services\Auth;
use Throwable;

/** Wires the services together and turns one request into one response. */
final class App
{
    public readonly View $view;
    public readonly Mailer $mailer;
    public readonly Auth $auth;
    public readonly Applications $applications;
    public readonly Uploads $uploads;
    private readonly Router $router;

    public function __construct(
        public readonly Config $config,
        public readonly Db $db,
        public readonly Session $session,
        string $root,
    ) {
        Url::$base = $config->basePath();
        $storage = $config->get('STORAGE_PATH', $root . '/storage');
        $this->view = new View($root . '/templates');
        $this->mailer = new Mailer($config, $storage . '/mail');
        $this->auth = new Auth($db, $session, $this->mailer, $config);
        $this->applications = new Applications($db, $this->mailer, $config);
        $this->uploads = new Uploads($storage . '/uploads', ['application/pdf' => 'pdf', 'image/jpeg' => 'jpg', 'image/png' => 'png'], 5 * 1024 * 1024);
        $this->router = Routes::build();
    }

    public function handle(Request $request): Response
    {
        try {
            $response = $this->dispatch($request);
        } catch (UserError $e) {
            // A broken rule outside a form: say so on a page the person can still open.
            $this->session->flash('error', $e->getMessage());
            $response = Response::redirect($this->returnPath($request));
        } catch (HttpException $e) {
            $response = $this->error($e->status, $e->getMessage());
        } catch (Throwable $e) {
            error_log((string) $e);
            $response = $this->error(500, $this->config->isProduction()
                ? 'Something went wrong on our side. Try again in a few minutes.'
                : $e->getMessage() . ' in ' . basename($e->getFile()) . ':' . $e->getLine());
        }

        return new Response($response->body, $response->status, $response->headers + $this->securityHeaders(), $response->filePath);
    }

    /** @param array<string, mixed> $data */
    public function render(string $template, string $title, array $data = [], int $status = 200): Response
    {
        $user = $this->auth->user();
        /** @var array<string, string> $errors */
        $errors = $data['errors'] ?? [];
        /** @var array<array-key, mixed> $old */
        $old = $data['old'] ?? [];

        return new Response($this->view->page($template, $data + [
            'title' => $title,
            'user' => $user,
            'form' => new Form($this->session->csrf(), $errors, $old),
            'flash' => $this->session->pullFlash(),
        ]), $status);
    }

    private function dispatch(Request $request): Response
    {
        $route = $this->router->match($request->method, $request->path);
        if ($request->method === 'POST') {
            // PHP drops the whole body when it is over the limit, which would look like a missing token.
            if ($request->body === [] && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
                throw new UserError('That upload is too large. Choose a smaller file.');
            }
            if (!$this->session->csrfMatches($request->text('_csrf'))) {
                throw new HttpException(419, 'This page was open too long. Go back, refresh it and try again.');
            }
        }

        $roles = $route['roles'];
        $user = $this->auth->user();
        if ($roles !== null) {
            if ($user === null) {
                $this->session->flash('info', 'Sign in to continue.');

                return Response::redirect('/sign-in');
            }
            if ($roles !== [] && !in_array($user->role, $roles, true)) {
                throw HttpException::forbidden();
            }
        }

        [$class, $method] = $route['handler'];
        /** @var Response */
        return (new $class($this))->$method($request, ...$route['params']);
    }

    private function error(int $status, string $message): Response
    {
        try {
            return $this->render('error', 'Page problem', ['status' => $status, 'message' => $message], $status);
        } catch (Throwable $e) {
            error_log((string) $e);

            return new Response('The system is unavailable. Try again in a few minutes.', 500, ['Content-Type' => 'text/plain; charset=utf-8']);
        }
    }

    /** Same-site path of the page that sent the form, or the start page. */
    private function returnPath(Request $request): string
    {
        $referer = $_SERVER['HTTP_REFERER'] ?? '';
        $path = is_string($referer) ? (string) parse_url($referer, PHP_URL_PATH) : '';
        $base = Url::$base;
        if ($base !== '' && str_starts_with($path, $base . '/')) {
            $path = substr($path, strlen($base));
        }
        $safe = preg_match('#^/[a-z0-9/-]*$#D', $path) === 1 && !str_starts_with($path, '//');
        // Never bounce back to the page that just failed on a GET, or the browser would loop.
        if (!$safe || ($request->method === 'GET' && $path === $request->path)) {
            return $this->auth->user() === null ? '/' : '/home';
        }

        return $path;
    }

    /** @return array<string, string> */
    private function securityHeaders(): array
    {
        $headers = [
            'Content-Security-Policy' => "default-src 'self'; img-src 'self' data:; object-src 'none'; base-uri 'none'; form-action 'self'; frame-ancestors 'none'",
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'DENY',
            'Referrer-Policy' => 'same-origin',
            'Permissions-Policy' => 'camera=(), microphone=(), geolocation=()',
            'Cache-Control' => 'no-store',
        ];
        if (str_starts_with($this->config->get('APP_URL'), 'https://')) {
            $headers['Strict-Transport-Security'] = 'max-age=31536000';
        }

        return $headers;
    }
}
