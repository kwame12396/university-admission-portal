<?php

declare(strict_types=1);

namespace App\Core;

use RuntimeException;

final class HttpException extends RuntimeException
{
    public function __construct(public readonly int $status, string $message)
    {
        parent::__construct($message);
    }

    public static function notFound(string $message = 'We could not find that page.'): self
    {
        return new self(404, $message);
    }

    public static function forbidden(): self
    {
        return new self(403, 'Your account does not have access to this page.');
    }
}
