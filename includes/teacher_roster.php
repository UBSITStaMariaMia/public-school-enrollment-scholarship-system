<?php
declare(strict_types=1);

function teacher_roster_membership_sql(): string
{
    // An application for the school year supersedes the legacy student placement.
    return "SELECT ea.student_id, ea.assigned_section_id AS section_id, ea.school_year_id
            FROM enrollment_applications ea
            WHERE ea.application_status = 'Approved'
              AND ea.assigned_section_id IS NOT NULL
            UNION ALL
            SELECT st.student_id, sec.section_id, sec.school_year_id
            FROM students st
            INNER JOIN sections sec ON sec.section_id = st.current_section_id
            WHERE NOT EXISTS (
                SELECT 1
                FROM enrollment_applications ea
                WHERE ea.student_id = st.student_id
                  AND ea.school_year_id = sec.school_year_id
            )";
}
