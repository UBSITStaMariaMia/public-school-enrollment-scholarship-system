<?php

function continuing_enrollment_grade(PDO $pdo, int $studentId, string $schoolYear, array $gradeLevels): ?int
{
    $query = $pdo->prepare(
        "SELECT COALESCE(
            (SELECT gl.grade_level
             FROM enrollment_applications ea
             INNER JOIN school_years sy ON sy.school_year_id = ea.school_year_id
             INNER JOIN grade_levels gl ON gl.grade_level_id = ea.requested_grade_level_id
             WHERE ea.student_id = st.student_id AND ea.application_status = 'Approved'
               AND sy.school_year < :application_year
             ORDER BY sy.school_year DESC
             LIMIT 1),
            CASE WHEN sy.school_year IS NULL OR sy.school_year < :placement_year THEN gl.grade_level END
         )
         FROM students st
         LEFT JOIN grade_levels gl ON gl.grade_level_id = st.current_grade_level_id
         LEFT JOIN sections sec ON sec.section_id = st.current_section_id
         LEFT JOIN school_years sy ON sy.school_year_id = sec.school_year_id
         WHERE st.student_id = :student_id"
    );
    $query->execute(['student_id' => $studentId, 'application_year' => $schoolYear, 'placement_year' => $schoolYear]);
    $currentGrade = $query->fetchColumn();

    if (!ctype_digit((string) $currentGrade) || (int) $currentGrade < 1) {
        return null;
    }

    foreach ($gradeLevels as $grade) {
        if ((int) $grade['grade_level'] === (int) $currentGrade + 1) {
            return (int) $grade['grade_level_id'];
        }
    }

    return null;
}
