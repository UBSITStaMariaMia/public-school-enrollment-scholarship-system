CREATE TABLE IF NOT EXISTS student_observed_values (
    student_id INT UNSIGNED NOT NULL,
    school_year_id INT UNSIGNED NOT NULL,
    indicator VARCHAR(32) NOT NULL,
    grading_period VARCHAR(32) NOT NULL,
    rating ENUM('AO', 'SO', 'RO', 'NO') NOT NULL,
    PRIMARY KEY (student_id, school_year_id, indicator, grading_period),
    FOREIGN KEY (student_id) REFERENCES students(student_id) ON DELETE CASCADE,
    FOREIGN KEY (school_year_id) REFERENCES school_years(school_year_id) ON DELETE CASCADE
) ENGINE=InnoDB;
