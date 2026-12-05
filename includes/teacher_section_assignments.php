<?php
declare(strict_types=1);

function section_teacher_assignments(PDO $pdo, array $sectionIds): array
{
    if (!$sectionIds) {
        return [];
    }

    $placeholders = implode(', ', array_fill(0, count($sectionIds), '?'));
    $query = $pdo->prepare(
        "SELECT tsa.assignment_id, tsa.section_id, tsa.teacher_user_id, u.username, u.account_status,
                sp.first_name, sp.middle_name, sp.last_name,
                (SELECT GROUP_CONCAT(sub.subject_name ORDER BY sub.subject_name SEPARATOR ', ')
                 FROM teacher_assignment_subjects assigned
                 JOIN subjects sub ON sub.subject_id = assigned.subject_id
                 WHERE assigned.assignment_id = tsa.assignment_id) AS assigned_subjects
         FROM teacher_section_assignments tsa
         JOIN sections sec ON sec.section_id = tsa.section_id AND sec.school_year_id = tsa.school_year_id
         JOIN users u ON u.user_id = tsa.teacher_user_id
         LEFT JOIN staff_profiles sp ON sp.user_id = u.user_id
         WHERE tsa.section_id IN ($placeholders)
         ORDER BY COALESCE(sp.last_name, u.username), sp.first_name, u.user_id"
    );
    $query->execute(array_values($sectionIds));

    $teachersBySection = [];
    foreach ($query->fetchAll() as $assignment) {
        $teachersBySection[$assignment['section_id']][] = $assignment;
    }

    return $teachersBySection;
}

function teacher_assignment_name(array $teacher): string
{
    $name = implode(' ', array_filter([
        $teacher['first_name'] ?? '',
        $teacher['middle_name'] ?? '',
        $teacher['last_name'] ?? '',
    ]));
    return $name ?: $teacher['username'];
}

function active_assignment_teachers(PDO $pdo): array
{
    return $pdo->query(
        "SELECT u.user_id, u.username, sp.first_name, sp.middle_name, sp.last_name,
                primary_subject.subject_id AS primary_subject_id, sub.subject_name AS primary_subject
         FROM users u
         JOIN roles r ON r.role_id = u.role_id
         LEFT JOIN staff_profiles sp ON sp.user_id = u.user_id
         LEFT JOIN teacher_primary_subjects primary_subject ON primary_subject.teacher_user_id = u.user_id
         LEFT JOIN subjects sub ON sub.subject_id = primary_subject.subject_id
         WHERE r.role_name = 'Teacher' AND u.account_status = 'Active'
         ORDER BY COALESCE(sp.last_name, u.username), sp.first_name, u.user_id"
    )->fetchAll();
}

function teacher_subject_options(PDO $pdo, ?int $gradeLevelId = null): array
{
    $where = $gradeLevelId === null ? '' : 'WHERE grade_level_id = :grade';
    $query = $pdo->prepare("SELECT subject_id, subject_name FROM subjects $where ORDER BY subject_name, subject_id");
    $query->execute($gradeLevelId === null ? [] : ['grade' => $gradeLevelId]);

    return $query->fetchAll(PDO::FETCH_KEY_PAIR);
}

function save_teacher_primary_subject(PDO $pdo, int $teacherId, ?int $subjectId): void
{
    if ($subjectId === null) {
        $query = $pdo->prepare('DELETE FROM teacher_primary_subjects WHERE teacher_user_id = :teacher');
        $query->execute(['teacher' => $teacherId]);
        return;
    }

    $query = $pdo->prepare(
        'INSERT INTO teacher_primary_subjects (teacher_user_id, subject_id) VALUES (:teacher, :subject)
         ON DUPLICATE KEY UPDATE subject_id = VALUES(subject_id)'
    );
    $query->execute(['teacher' => $teacherId, 'subject' => $subjectId]);
}

function save_teacher_assignment(
    PDO $pdo,
    int $teacherId,
    int $sectionId,
    int $schoolYearId,
    int $assignedBy,
    ?int $subjectId = null
): void {
    $scope = ['teacher' => $teacherId, 'section' => $sectionId, 'year' => $schoolYearId];
    $eligible = "u.user_id = :teacher AND r.role_name = 'Teacher' AND u.account_status = 'Active'
        AND sec.section_id = :section AND sec.school_year_id = :year";
    $eligibleSubject = $subjectId === null ? '' : 'AND EXISTS (
        SELECT 1 FROM subjects sub WHERE sub.subject_id = :subject AND sub.grade_level_id = sec.grade_level_id
    )';
    $params = $subjectId === null ? $scope : $scope + ['subject' => $subjectId];
    $upsert = $subjectId === null ? '' : 'ON DUPLICATE KEY UPDATE assignment_id = teacher_section_assignments.assignment_id';

    if ($subjectId !== null) {
        $pdo->beginTransaction();
    }
    try {
        $assignment = $pdo->prepare(
            "INSERT INTO teacher_section_assignments (teacher_user_id, section_id, school_year_id, assigned_by)
             SELECT u.user_id, sec.section_id, sec.school_year_id, :assigned_by
             FROM users u
             JOIN roles r ON r.role_id = u.role_id
             CROSS JOIN sections sec
             WHERE $eligible $eligibleSubject
             $upsert"
        );
        $assignment->execute($params + ['assigned_by' => $assignedBy]);

        if ($subjectId === null) {
            if ($assignment->rowCount() !== 1) {
                throw new RuntimeException('Select an active teacher and a section that belongs to the selected school year.');
            }
            return;
        }

        $subjectAssignment = $pdo->prepare(
            "INSERT INTO teacher_assignment_subjects (assignment_id, subject_id)
             SELECT a.assignment_id, :assigned_subject
             FROM teacher_section_assignments a
             JOIN users u ON u.user_id = a.teacher_user_id
             JOIN roles r ON r.role_id = u.role_id
             JOIN sections sec ON sec.section_id = a.section_id AND sec.school_year_id = a.school_year_id
             WHERE $eligible $eligibleSubject"
        );
        $subjectAssignment->execute($params + ['assigned_subject' => $subjectId]);
        if ($subjectAssignment->rowCount() !== 1) {
            throw new RuntimeException('Select an active teacher and a subject offered for the section grade.');
        }
        $pdo->commit();
    } catch (Throwable $exception) {
        if ($subjectId !== null && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $exception;
    }
}
