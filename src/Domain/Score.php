<?php

declare(strict_types=1);

namespace App\Domain;

/** An admission score is the total of the six best subjects, so the most anyone can get is 6 x 8 = 48. */
final class Score
{
    public const SUBJECTS = 6;
    public const BEST = 8;
    public const MAX = self::SUBJECTS * self::BEST;

    /**
     * The results that count, best first.
     *
     * @param list<array<string, mixed>> $results
     * @return list<array<string, mixed>>
     */
    public static function counted(array $results): array
    {
        usort($results, static fn (array $a, array $b): int => $b['points'] <=> $a['points']);

        return array_slice($results, 0, self::SUBJECTS);
    }

    /** @param list<array<string, mixed>> $results */
    public static function total(array $results): int
    {
        return (int) array_sum(array_column(self::counted($results), 'points'));
    }
}
