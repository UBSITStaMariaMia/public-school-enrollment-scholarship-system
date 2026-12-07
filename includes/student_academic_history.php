<?php
declare(strict_types=1);

function student_academic_history(PDO $pdo, int $studentId): array
{
    $query = $pdo->prepare(
        "SELECT records.school_year_id, sy.school_year, g.grade_level, sub.subject_id, sub.subject_name,
                records.grading_period, records.grade
         FROM (
             SELECT school_year_id, subject_id, grading_period, grade, record_id
             FROM academic_records WHERE student_id = :grades_student
             UNION ALL
             SELECT school_year_id, subject_id, NULL, NULL, 0
             FROM student_subject_enrollments WHERE student_id = :enrolled_student AND enrollment_status <> 'Dropped'
         ) records
         JOIN school_years sy ON sy.school_year_id = records.school_year_id
         JOIN subjects sub ON sub.subject_id = records.subject_id
         JOIN grade_levels g ON g.grade_level_id = sub.grade_level_id
         ORDER BY sy.school_year DESC, g.grade_level DESC, sub.subject_name, records.record_id DESC"
    );
    $query->execute(['grades_student' => $studentId, 'enrolled_student' => $studentId]);
    $history = [];
    foreach ($query as $row) {
        $key = $row['school_year_id'] . ':' . $row['grade_level'];
        $history[$key] ??= ['year' => $row['school_year'], 'grade_level' => $row['grade_level'], 'subjects' => []];
        $subjects = &$history[$key]['subjects'];
        $subjects[$row['subject_id']] ??= ['name' => $row['subject_name'], 'grades' => []];
        if ($row['grading_period'] !== null && $row['grade'] !== null) {
            $subjects[$row['subject_id']]['grades'][strtolower($row['grading_period'])] ??= $row['grade'];
        }
        unset($subjects);
    }

    foreach ($history as &$year) {
        $periods = array_flip(array_map('strtolower', school_grading_periods($year['year'])));
        $finals = [];
        foreach ($year['subjects'] as &$subject) {
            $grades = $subject['grades'];
            $final = $grades['final grade'] ?? $grades['final rating'] ?? $grades['final'] ?? null;
            $periodGrades = array_intersect_key($grades, $periods);
            if ($final === null && count($periodGrades) === count($periods)) {
                $final = array_sum($periodGrades) / count($periods);
            }
            $subject['final'] = $final === null ? null : (int) round((float) $final);
            if ($subject['final'] !== null) {
                $finals[] = $subject['final'];
            }
        }
        unset($subject);
        $year['general_average'] = count($finals) === count($year['subjects'])
            ? (int) round(array_sum($finals) / count($finals)) : null;
    }
    unset($year);
    return $history;
}

function student_attendance_for_school_year(PDO $pdo, int $studentId, array $schoolYear): array
{
    $params = ['student' => $studentId, 'year' => $schoolYear['school_year_id']];
    $conditions = [];
    foreach (['start_date' => '>=', 'end_date' => '<='] as $key => $operator) {
        if (!empty($schoolYear[$key])) {
            $conditions[] = "ar.attendance_date $operator :$key";
            $params[$key] = $schoolYear[$key];
        }
    }
    $hasDates = count($conditions) === 2;
    $subjectScope = 'EXISTS (
        SELECT 1 FROM student_subject_enrollments enrolled
        WHERE enrolled.student_id = ar.student_id AND enrolled.subject_id = ar.subject_id AND enrolled.school_year_id = :year
    )';
    if ($hasDates) {
        $conditions[] = "(ar.subject_id IS NULL OR $subjectScope)";
    } else {
        $conditions[] = $subjectScope . ' AND NOT EXISTS (
            SELECT 1 FROM student_subject_enrollments other
            WHERE other.student_id = ar.student_id AND other.subject_id = ar.subject_id AND other.school_year_id <> :other_year
        )';
        $params['other_year'] = $schoolYear['school_year_id'];
    }
    $conditions = implode(' AND ', $conditions);
    $query = $pdo->prepare(
        "SELECT ar.subject_id, ar.attendance_date, ar.attendance_status, ar.recorded_at, ar.remarks,
                sub.subject_code, sub.subject_name, u.username AS recorded_by_name
         FROM attendance_records ar
         LEFT JOIN subjects sub ON sub.subject_id = ar.subject_id
         LEFT JOIN users u ON u.user_id = ar.recorded_by
         WHERE ar.student_id = :student AND $conditions
         ORDER BY ar.attendance_date DESC, ar.attendance_id DESC"
    );
    $query->execute($params);

    $details = [];
    $summary = [];
    foreach ($query as $record) {
        $subjectId = $record['subject_id'] ?? 'daily';
        $key = $subjectId . ':' . $record['attendance_date'];
        if (isset($details[$key])) {
            continue;
        }
        $details[$key] = $record;
        $summary[$subjectId] ??= ['subject' => $record['subject_name'] ?? 'Daily Attendance', 'marks' => array_fill_keys(PORTAL_ATTENDANCE_STATUSES, 0)];
        $summary[$subjectId]['marks'][$record['attendance_status']]++;
    }
    return ['summary' => $summary, 'details' => array_slice(array_values($details), 0, 30)];
}
