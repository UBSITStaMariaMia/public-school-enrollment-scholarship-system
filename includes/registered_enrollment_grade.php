<?php
declare(strict_types=1);

function active_enrollment_school_year(PDO $pdo): ?array
{
    $year = $pdo->query("SELECT school_year_id, school_year FROM school_years
        WHERE status = 'Active' ORDER BY school_year_id DESC LIMIT 1")->fetch();
    return $year ?: null;
}

function junior_high_enrollment_grades(PDO $pdo): array
{
    $query = $pdo->query("SELECT grade_level_id, grade_level FROM grade_levels
        WHERE grade_level IN ('7', '8', '9', '10') ORDER BY CAST(grade_level AS UNSIGNED)");
    return array_column($query->fetchAll(), null, 'grade_level_id');
}

function registered_enrollment_grade(PDO $pdo, int $studentId, int $yearId): ?int
{
    $query = $pdo->prepare('SELECT grade_level_id FROM registered_enrollment_grades
        WHERE student_id = :student AND school_year_id = :year');
    $query->execute(['student' => $studentId, 'year' => $yearId]);
    $gradeId = $query->fetchColumn();
    return $gradeId === false ? null : (int) $gradeId;
}

function save_registered_enrollment_grade(PDO $pdo, int $studentId, int $yearId, int $gradeId): void
{
    $query = $pdo->prepare('INSERT INTO registered_enrollment_grades (student_id, school_year_id, grade_level_id)
        VALUES (:student, :year, :grade) ON DUPLICATE KEY UPDATE grade_level_id = VALUES(grade_level_id)');
    $query->execute(['student' => $studentId, 'year' => $yearId, 'grade' => $gradeId]);
}

function enrollment_application_exists(PDO $pdo, int $studentId, int $yearId): bool
{
    $query = $pdo->prepare('SELECT 1 FROM enrollment_applications WHERE student_id = :student AND school_year_id = :year LIMIT 1');
    $query->execute(['student' => $studentId, 'year' => $yearId]);
    return (bool) $query->fetchColumn();
}
