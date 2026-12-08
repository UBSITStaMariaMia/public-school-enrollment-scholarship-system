CREATE TABLE IF NOT EXISTS registered_enrollment_grades (
    student_id INT UNSIGNED NOT NULL,
    school_year_id INT UNSIGNED NOT NULL,
    grade_level_id INT UNSIGNED NOT NULL,
    PRIMARY KEY (student_id, school_year_id),
    FOREIGN KEY (student_id) REFERENCES students (student_id) ON DELETE CASCADE,
    FOREIGN KEY (school_year_id) REFERENCES school_years (school_year_id) ON DELETE CASCADE,
    FOREIGN KEY (grade_level_id) REFERENCES grade_levels (grade_level_id)
) ENGINE=InnoDB;
