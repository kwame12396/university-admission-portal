<?php

declare(strict_types=1);

namespace App\Domain;

/** Qualification types, with the subjects and grades each one allows. */
final class Qualification
{
    public const LABELS = ['BGCSE' => 'BGCSE', 'IGCSE' => 'IGCSE', 'IB' => 'International Baccalaureate (IB)', 'Matric' => 'Matric (NSC)', 'Other' => 'Another qualification'];

    private const LETTERS = ['A*' => 8, 'A' => 7, 'B' => 6, 'C' => 5, 'D' => 4, 'E' => 3, 'F' => 2, 'G' => 1, 'U' => 0];

    // IB and Matric use 7 (best) to 1. This project places 7 level with A*, which is an assumption and not an official conversion.
    private const NUMBERS = ['7' => 8, '6' => 7, '5' => 6, '4' => 5, '3' => 4, '2' => 3, '1' => 0];

    private const SUBJECTS = [
        'BGCSE' => [
            'English Language', 'Setswana', 'Mathematics', 'Combined Science', 'Physics',
            'Chemistry', 'Biology', 'Agriculture', 'Accounting', 'Business Studies',
            'Economics', 'History', 'Geography', 'Religious Education', 'Art & Design',
            'Physical Education', 'Computer Studies', 'Home Management', 'Design & Technology', 'French',
        ],
        'IGCSE' => [
            'English Language', 'English Literature', 'Mathematics (Core)', 'Mathematics (Extended)', 'Additional Mathematics',
            'Biology', 'Chemistry', 'Physics', 'Combined Science', 'Co-ordinated Sciences',
            'Accounting', 'Business Studies', 'Economics', 'Geography', 'History',
            'Sociology', 'Travel & Tourism', 'Computer Science', 'ICT', 'Art & Design',
            'Music', 'Physical Education', 'French', 'Afrikaans', 'Portuguese',
            'Setswana',
        ],
        'IB' => [
            'English A: Language & Literature', 'English A: Literature', 'French B', 'Spanish B', 'Mathematics: Analysis & Approaches',
            'Mathematics: Applications & Interpretation', 'Biology', 'Chemistry', 'Physics', 'Environmental Systems & Societies',
            'Economics', 'Business Management', 'History', 'Geography', 'Psychology',
            'Philosophy', 'Computer Science', 'Film', 'Music', 'Visual Arts',
        ],
        'Matric' => [
            'English Home Language', 'English First Additional Language', 'Afrikaans Home Language', 'Afrikaans First Additional Language', 'Setswana Home Language',
            'Sesotho Home Language', 'Mathematics', 'Mathematical Literacy', 'Technical Mathematics', 'Physical Sciences',
            'Life Sciences', 'Technical Sciences', 'Geography', 'History', 'Business Studies',
            'Economics', 'Accounting', 'Consumer Studies', 'Computer Applications Technology (CAT)', 'Information Technology (IT)',
            'Engineering Graphics & Design', 'Electrical Technology', 'Civil Technology', 'Mechanical Technology', 'Agricultural Sciences',
            'Agricultural Technology', 'Life Orientation', 'Religion Studies',
        ],
        'Other' => [
            'English Language', 'Mathematics', 'Biology', 'Chemistry', 'Physics',
            'History', 'Geography', 'Economics', 'Business Studies', 'Computer Science',
            'Art & Design', 'Physical Education', 'French', 'Sociology', 'Psychology',
        ],
    ];

    // Two versions of one subject. Counting both would score the same knowledge twice.
    private const CLASHES = [
        ['Mathematics (Core)', 'Mathematics (Extended)'],
        ['Mathematics: Analysis & Approaches', 'Mathematics: Applications & Interpretation'],
        ['Mathematics', 'Mathematical Literacy', 'Technical Mathematics'],
        ['English Home Language', 'English First Additional Language'],
        ['Afrikaans Home Language', 'Afrikaans First Additional Language'],
    ];

    /**
     * @param list<string> $chosen
     * @return string|null the chosen subject that cannot be combined with this one
     */
    public static function clash(string $subject, array $chosen): ?string
    {
        foreach (self::CLASHES as $group) {
            if (in_array($subject, $group, true)) {
                return array_values(array_intersect($group, $chosen))[0] ?? null;
            }
        }

        return null;
    }

    /** @return list<string> */
    public static function subjects(string $type): array
    {
        return self::SUBJECTS[$type] ?? [];
    }

    /** @return array<array-key, int> grade => points, best first */
    public static function grades(string $type): array
    {
        return in_array($type, ['IB', 'Matric'], true) ? self::NUMBERS : self::LETTERS;
    }

    public static function points(string $type, string $grade): ?int
    {
        return self::grades($type)[$grade] ?? null;
    }
}
