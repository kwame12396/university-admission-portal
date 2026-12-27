<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Domain\Catalogue;
use App\Domain\Qualification;
use App\Domain\Score;
use App\Domain\Status;
use App\Services\Applications;
use PHPUnit\Framework\TestCase;

final class ScoreTest extends TestCase
{
    /** @return list<array{subject: string, points: int}> */
    private static function results(int ...$points): array
    {
        return array_map(static fn (int $p): array => ['subject' => 'Any', 'points' => $p], array_values($points));
    }

    public function testOnlyTheSixBestCount(): void
    {
        self::assertSame(39, Score::total(self::results(3, 8, 7, 5, 6, 7, 6, 0)));
        self::assertSame(48, Score::total(self::results(8, 8, 8, 8, 8, 8, 8)));
    }

    public function testFewerThanSixAreAllCounted(): void
    {
        self::assertSame(11, Score::total(self::results(5, 6)));
        self::assertSame(0, Score::total([]));
    }

    public function testEveryQualificationReachesTheSameMaximum(): void
    {
        foreach (array_keys(Qualification::LABELS) as $type) {
            self::assertSame(Score::BEST, array_values(Qualification::grades($type))[0]);
            self::assertGreaterThanOrEqual(Score::SUBJECTS, count(Qualification::subjects($type)));
        }
    }

    public function testGradesBelongToTheirQualification(): void
    {
        self::assertSame(8, Qualification::points('IB', '7'));
        self::assertNull(Qualification::points('IB', 'A'));
        self::assertNull(Qualification::points('BGCSE', '7'));
        self::assertNull(Qualification::points('BGCSE', 'Z'));
    }

    public function testReadsResultsAndIgnoresPointsFromTheBrowser(): void
    {
        $read = Applications::readResults('BGCSE', [['subject' => 'Mathematics', 'grade' => 'C', 'points' => '8'], ['subject' => '', 'grade' => ''], 'nonsense']);

        self::assertSame([['subject' => 'Mathematics', 'grade' => 'C', 'points' => 5]], $read['results']);
        self::assertSame([], $read['errors']);
    }

    public function testExplainsBadRows(): void
    {
        $read = Applications::readResults('BGCSE', [
            ['subject' => 'Mathematics', 'grade' => 'A'], ['subject' => 'Mathematics', 'grade' => 'A*'], ['subject' => 'Wizardry', 'grade' => 'A'], ['subject' => 'Physics', 'grade' => ''],
        ]);

        self::assertSame(['subject-1', 'subject-2', 'grade-3'], array_keys($read['errors']));
    }

    public function testCatalogueHasMoreThanEightyDifferentProgrammes(): void
    {
        $names = array_merge(...array_values(Catalogue::PROGRAMMES));

        self::assertGreaterThan(80, count($names));
        self::assertSame($names, array_values(array_unique($names)));
    }

    public function testDecisionsOnlyFollowAReview(): void
    {
        self::assertArrayNotHasKey('accepted', Status::next('pending'));
        self::assertArrayHasKey('accepted', Status::next('review'));
        self::assertSame([], Status::next('draft'));
    }
}
