<?php

declare(strict_types=1);

namespace App\Domain;

/** The signed-in person. */
final class User
{
    public const APPLICANT = 'applicant';
    public const ADMIN = 'admin';

    public function __construct(
        public readonly int $id,
        public readonly string $email,
        public readonly string $role,
        public readonly string $name,
    ) {
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ADMIN;
    }
}
