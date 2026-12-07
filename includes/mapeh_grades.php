<?php
declare(strict_types=1);

const MAPEH_COMPONENTS = [
    'music_arts' => 'Music and Arts',
    'pe_health' => 'Physical Education and Health',
];

function is_mapeh_subject(string $code): bool
{
    return preg_match('/^MAPEH(?:[-_ ]?(?:[7-9]|10))?$/iD', $code) === 1;
}

function mapeh_component_grades(PDO $pdo, array $scope): array
{
    $query = $pdo->prepare(
        'SELECT subject_id, grading_period, component, grade FROM mapeh_component_grades
         WHERE student_id = :student_id AND school_year_id = :school_year_id'
    );
    $query->execute($scope);
    $grades = [];
    foreach ($query as $row) {
        $grades[$row['subject_id']][$row['grading_period']][$row['component']] = $row['grade'];
    }
    return $grades;
}

function save_mapeh_component_grades(PDO $pdo, array $scope, array $subjectCodes, array $periods, mixed $grades, mixed $previous, int $recorderId): bool
{
    if (!is_array($grades) || !is_array($previous)) {
        throw new RuntimeException('Submit valid MAPEH component grades.');
    }
    if (!$grades) {
        return false;
    }

    $current = mapeh_component_grades($pdo, $scope);
    $save = $pdo->prepare(
        'INSERT INTO mapeh_component_grades (student_id, subject_id, school_year_id, grading_period, component, grade)
         VALUES (:student_id, :subject_id, :school_year_id, :grading_period, :component, :grade)
         ON DUPLICATE KEY UPDATE grade = VALUES(grade)'
    );
    $modified = [];

    foreach ($grades as $subjectId => $components) {
        if (!is_mapeh_subject($subjectCodes[$subjectId] ?? '') || !is_array($components)) {
            throw new RuntimeException('Select a MAPEH subject enrolled by this student.');
        }
        foreach ($components as $component => $entries) {
            if (!isset(MAPEH_COMPONENTS[$component]) || !is_array($entries)) {
                throw new RuntimeException('Select a valid MAPEH component.');
            }
            foreach ($entries as $period => $input) {
                $baseline = $previous[$subjectId][$component][$period] ?? null;
                if (!in_array($period, $periods, true) || !is_string($input) || !is_string($baseline)
                    || ($baseline !== '' && !is_numeric($baseline))) {
                    throw new RuntimeException('Submit a valid MAPEH grading period and grade.');
                }
                if ($input === '') {
                    continue;
                }
                if (!is_numeric($input) || (float) $input < 0 || (float) $input > 100) {
                    throw new RuntimeException('MAPEH component grades must be numbers between 0 and 100.');
                }
                $grade = round((float) $input, 2);
                $stored = $current[$subjectId][$period][$component] ?? null;
                if (($baseline !== '' && (float) $baseline === $grade)
                    || ($stored !== null && (float) $stored === $grade)) {
                    continue;
                }
                if (($stored === null && $baseline !== '')
                    || ($stored !== null && ($baseline === '' || (float) $baseline !== (float) $stored))) {
                    throw new RuntimeException('A MAPEH grade changed after you opened this card. Review the latest grades and try again.');
                }
                $save->execute($scope + ['subject_id' => $subjectId, 'grading_period' => $period, 'component' => $component, 'grade' => $grade]);
                $current[$subjectId][$period][$component] = $grade;
                $modified[$subjectId][$period] = true;
            }
        }
    }

    foreach ($modified as $subjectId => $updatedPeriods) {
        foreach ($updatedPeriods as $period => $_) {
            $marks = $current[$subjectId][$period];
            if (count($marks) === count(MAPEH_COMPONENTS)) {
                $overall = round(array_sum($marks) / count(MAPEH_COMPONENTS));
                save_student_grade($pdo, $scope + ['subject_id' => $subjectId, 'grading_period' => $period], $overall, $recorderId, null, preserveRemarks: true);
            }
        }
    }
    return $modified !== [];
}
