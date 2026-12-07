<?php
declare(strict_types=1);

const OBSERVED_VALUE_INDICATORS = [
    'Maka-Diyos' => [
        'spiritual_respect' => 'Respects others’ spiritual beliefs while expressing their own.',
        'truthfulness' => 'Acts honestly and upholds what is true.',
    ],
    'Makatao' => [
        'respect_differences' => 'Shows sensitivity to personal, social, and cultural differences.',
        'solidarity' => 'Works with others and supports the group.',
    ],
    'Makakalikasan' => [
        'environment' => 'Protects the environment and uses resources responsibly.',
    ],
    'Makabansa' => [
        'citizenship' => 'Takes pride in being Filipino and fulfills civic responsibilities.',
        'participation' => 'Behaves responsibly in school and community activities.',
    ],
];

const OBSERVED_VALUE_MARKS = ['AO' => 'Always Observed', 'SO' => 'Sometimes Observed', 'RO' => 'Rarely Observed', 'NO' => 'Not Observed'];

function student_observed_values(PDO $pdo, array $scope): array
{
    $query = $pdo->prepare(
        'SELECT indicator, grading_period, rating FROM student_observed_values
         WHERE student_id = :student AND school_year_id = :year'
    );
    $query->execute($scope);
    $ratings = [];
    foreach ($query as $row) {
        $ratings[$row['indicator']][$row['grading_period']] = $row['rating'];
    }
    return $ratings;
}

function save_observed_values(PDO $pdo, array $scope, array $periods, mixed $ratings, mixed $previous): bool
{
    if (!is_array($ratings) || !is_array($previous)) {
        throw new RuntimeException('Submit valid Observed Values ratings.');
    }
    if (!$ratings) {
        return false;
    }

    $indicators = array_merge(...array_values(OBSERVED_VALUE_INDICATORS));
    $current = student_observed_values($pdo, $scope);
    $save = $pdo->prepare(
        'INSERT INTO student_observed_values (student_id, school_year_id, indicator, grading_period, rating)
         VALUES (:student, :year, :indicator, :period, :rating)
         ON DUPLICATE KEY UPDATE rating = VALUES(rating)'
    );
    $clear = $pdo->prepare(
        'DELETE FROM student_observed_values WHERE student_id = :student AND school_year_id = :year
         AND indicator = :indicator AND grading_period = :period'
    );
    $changed = false;

    foreach ($ratings as $indicator => $entries) {
        if (!isset($indicators[$indicator]) || !is_array($entries)) {
            throw new RuntimeException('Select a valid behavior indicator.');
        }
        foreach ($entries as $period => $rating) {
            $baseline = $previous[$indicator][$period] ?? null;
            if (!in_array($period, $periods, true) || !is_string($rating) || !is_string($baseline)
                || ($rating !== '' && !isset(OBSERVED_VALUE_MARKS[$rating]))
                || ($baseline !== '' && !isset(OBSERVED_VALUE_MARKS[$baseline]))) {
                throw new RuntimeException('Select a valid grading period and Observed Values rating.');
            }
            $stored = $current[$indicator][$period] ?? '';
            if ($rating === $baseline || $rating === $stored) {
                continue;
            }
            if ($stored !== $baseline) {
                throw new RuntimeException('An Observed Values rating changed after you opened this card. Review the latest ratings and try again.');
            }
            $cell = $scope + ['indicator' => $indicator, 'period' => $period];
            if ($rating === '') {
                $clear->execute($cell);
            } else {
                $save->execute($cell + ['rating' => $rating]);
            }
            $changed = true;
        }
    }
    return $changed;
}
