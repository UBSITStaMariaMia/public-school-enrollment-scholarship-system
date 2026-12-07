<?php
declare(strict_types=1);

function save_student_grade(PDO $pdo, array $key, float $grade, int $recorderId, ?string $remarks, ?string $previous = null, bool $preserveRemarks = false): void
{
    $find = $pdo->prepare(
        'SELECT record_id, grade, remarks FROM academic_records
         WHERE student_id = :student_id AND subject_id = :subject_id
           AND school_year_id = :school_year_id AND grading_period = :grading_period
         ORDER BY record_id DESC LIMIT 1 FOR UPDATE'
    );
    $find->execute($key);
    $record = $find->fetch();

    if ($previous !== null) {
        if ($record && (float) $record['grade'] === $grade) {
            return;
        }
        if (($record && ($previous === '' || (float) $record['grade'] !== (float) $previous))
            || (!$record && $previous !== '')) {
            throw new RuntimeException('A grade changed after you opened this card. Review the latest grades and try again.');
        }
    }

    if ($previous !== null || $preserveRemarks) {
        $remarks = $record['remarks'] ?? null;
    }
    $values = ['grade' => $grade, 'remarks' => $remarks, 'recorded_by' => $recorderId];
    if ($record) {
        $save = $pdo->prepare(
            'UPDATE academic_records SET grade = :grade, remarks = :remarks, recorded_by = :recorded_by
             WHERE record_id = :record_id'
        );
        $save->execute($values + ['record_id' => $record['record_id']]);
    } else {
        $save = $pdo->prepare(
            'INSERT INTO academic_records (student_id, subject_id, school_year_id, grading_period, grade, remarks, recorded_by)
             VALUES (:student_id, :subject_id, :school_year_id, :grading_period, :grade, :remarks, :recorded_by)'
        );
        $save->execute($key + $values);
    }
}
