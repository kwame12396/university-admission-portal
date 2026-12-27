<?php

declare(strict_types=1);

namespace App\Domain;

final class DocumentType
{
    public const REQUIRED = ['id', 'certificate'];

    /** @return array<string, string> */
    public static function labels(string $qualification): array
    {
        $certificate = $qualification === 'Other' ? 'Qualification certificate' : "{$qualification} certificate";

        return ['id' => 'National ID or passport', 'certificate' => $certificate, 'transcript' => 'Transcript', 'birth' => 'Birth certificate', 'other' => 'Other document'];
    }
}
