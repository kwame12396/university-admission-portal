<?php

declare(strict_types=1);

namespace App\Controllers;

use App\App;
use App\Core\HttpException;
use App\Core\Response;
use App\Domain\User;

abstract class Controller
{
    final public function __construct(protected readonly App $app)
    {
    }

    protected function user(): User
    {
        return $this->app->auth->user() ?? throw HttpException::forbidden();
    }

    protected function done(string $path, string $message): Response
    {
        $this->app->session->flash('success', $message);

        return Response::redirect($path);
    }

    /** @return array<string, array<int, string>> faculty => id => name */
    protected function programmesByFaculty(bool $openOnly): array
    {
        $groups = [];
        foreach ($this->app->db->all('SELECT id, faculty, name FROM programmes' . ($openOnly ? ' WHERE is_open = 1' : '') . ' ORDER BY faculty, name') as $row) {
            $groups[(string) $row['faculty']][(int) $row['id']] = (string) $row['name'];
        }

        return $groups;
    }
}
