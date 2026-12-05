ALTER TABLE subjects ADD COLUMN IF NOT EXISTS is_core TINYINT(1) NOT NULL DEFAULT 0;
ALTER TABLE student_subject_enrollments ADD COLUMN IF NOT EXISTS auto_assigned TINYINT(1) NOT NULL DEFAULT 0;

INSERT INTO subjects (subject_code, subject_name, grade_level_id, is_core)
SELECT CONCAT(area.code, gl.grade_level), CONCAT(area.name, ' ', gl.grade_level), gl.grade_level_id, 1
FROM grade_levels gl
CROSS JOIN (
    SELECT 'FIL' AS code, 'Filipino' AS name
    UNION ALL SELECT 'ENG', 'English'
    UNION ALL SELECT 'MATH', 'Mathematics'
    UNION ALL SELECT 'SCI', 'Science'
    UNION ALL SELECT 'AP', 'Araling Panlipunan'
    UNION ALL SELECT 'ESP', 'Values Education'
    UNION ALL SELECT 'TLE', 'Technology and Livelihood Education'
    UNION ALL SELECT 'MAPEH', 'MAPEH'
) area
WHERE gl.grade_level BETWEEN 7 AND 10
ON DUPLICATE KEY UPDATE is_core = IF(subjects.grade_level_id = VALUES(grade_level_id), 1, subjects.is_core);

INSERT INTO student_subject_enrollments
    (student_id, subject_id, school_year_id, enrollment_status, auto_assigned)
SELECT DISTINCT roster.student_id, sub.subject_id, roster.school_year_id, 'Enrolled', 1
FROM (
    SELECT ea.student_id, ea.assigned_section_id AS section_id, ea.school_year_id
    FROM enrollment_applications ea
    WHERE ea.application_status = 'Approved' AND ea.assigned_section_id IS NOT NULL
    UNION
    SELECT st.student_id, sec.section_id, sec.school_year_id
    FROM students st
    JOIN sections sec ON sec.section_id = st.current_section_id
    WHERE NOT EXISTS (
        SELECT 1 FROM enrollment_applications ea
        WHERE ea.student_id = st.student_id AND ea.school_year_id = sec.school_year_id
          AND ea.application_status = 'Approved' AND ea.assigned_section_id IS NOT NULL
    )
) roster
JOIN sections sec ON sec.section_id = roster.section_id AND sec.school_year_id = roster.school_year_id
JOIN school_years sy ON sy.school_year_id = sec.school_year_id AND sy.status = 'Active'
JOIN subjects sub ON sub.grade_level_id = sec.grade_level_id AND sub.is_core = 1
ON DUPLICATE KEY UPDATE auto_assigned = student_subject_enrollments.auto_assigned;
