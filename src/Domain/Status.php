<?php

declare(strict_types=1);

namespace App\Domain;

final class Status
{
    public const LABELS = ['draft' => 'Draft', 'pending' => 'Pending', 'review' => 'Under review', 'accepted' => 'Accepted', 'rejected' => 'Rejected'];

    /** What an administrator can do next. Going back to draft lets the applicant correct something. */
    private const NEXT = [
        'draft' => [],
        'pending' => ['review' => 'Start review', 'draft' => 'Return for corrections'],
        'review' => ['accepted' => 'Accept', 'rejected' => 'Reject', 'draft' => 'Return for corrections'],
        'accepted' => ['review' => 'Reopen'],
        'rejected' => ['review' => 'Reopen'],
    ];

    /** @return array<string, string> */
    public static function next(string $status): array
    {
        return self::NEXT[$status] ?? [];
    }
}
