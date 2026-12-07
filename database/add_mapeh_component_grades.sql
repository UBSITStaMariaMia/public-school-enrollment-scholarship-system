CREATE TABLE IF NOT EXISTS mapeh_component_grades (
    student_id INT UNSIGNED NOT NULL,
    subject_id INT UNSIGNED NOT NULL,
    school_year_id INT UNSIGNED NOT NULL,
    grading_period VARCHAR(32) NOT NULL,
    component ENUM('music_arts', 'pe_health') NOT NULL,
    grade DECIMAL(5,2) NOT NULL,
    PRIMARY KEY (student_id, subject_id, school_year_id, grading_period, component),
    FOREIGN KEY (student_id) REFERENCES students(student_id) ON DELETE CASCADE,
    FOREIGN KEY (subject_id) REFERENCES subjects(subject_id) ON DELETE CASCADE,
    FOREIGN KEY (school_year_id) REFERENCES school_years(school_year_id) ON DELETE CASCADE
) ENGINE=InnoDB;
