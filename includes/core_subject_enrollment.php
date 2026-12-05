<?php
declare(strict_types=1);

function sync_approved_core_subjects(PDO $pdo, int $studentId, int $schoolYearId, int $reviewerId): void
{
    $scope = ['student' => $studentId, 'school_year' => $schoolYearId];
    $restore = $pdo->prepare(
        "INSERT INTO student_subject_enrollments
            (student_id, subject_id, school_year_id, enrollment_status, assigned_by, auto_assigned)
         SELECT DISTINCT ea.student_id, sub.subject_id, ea.school_year_id, 'Enrolled', :reviewer, 1
         FROM enrollment_applications ea
         JOIN sections sec ON sec.section_id = ea.assigned_section_id AND sec.school_year_id = ea.school_year_id
         JOIN subjects sub ON sub.grade_level_id = sec.grade_level_id AND sub.is_core = 1
         WHERE ea.student_id = :student AND ea.school_year_id = :school_year AND ea.application_status = 'Approved'
         ON DUPLICATE KEY UPDATE enrollment_status = CASE
             WHEN student_subject_enrollments.auto_assigned = 1
                  AND student_subject_enrollments.enrollment_status = 'Dropped'
             THEN 'Enrolled'
             ELSE student_subject_enrollments.enrollment_status
         END"
    );
    $restore->execute($scope + ['reviewer' => $reviewerId]);

    $drop = $pdo->prepare(
        "UPDATE student_subject_enrollments se
         JOIN subjects sub ON sub.subject_id = se.subject_id
         SET se.enrollment_status = 'Dropped'
         WHERE se.student_id = :student AND se.school_year_id = :school_year
           AND se.auto_assigned = 1 AND se.enrollment_status = 'Enrolled'
           AND NOT EXISTS (
               SELECT 1 FROM enrollment_applications ea
               JOIN sections sec ON sec.section_id = ea.assigned_section_id AND sec.school_year_id = ea.school_year_id
               WHERE ea.student_id = se.student_id AND ea.school_year_id = se.school_year_id
                 AND ea.application_status = 'Approved' AND sec.grade_level_id = sub.grade_level_id
           )"
    );
    $drop->execute($scope);
}
