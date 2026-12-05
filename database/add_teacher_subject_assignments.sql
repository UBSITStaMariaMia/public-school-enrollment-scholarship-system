CREATE TABLE IF NOT EXISTS teacher_primary_subjects (
    teacher_user_id INT UNSIGNED NOT NULL PRIMARY KEY,
    subject_id INT UNSIGNED NOT NULL,
    CONSTRAINT fk_teacher_primary_user FOREIGN KEY (teacher_user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    CONSTRAINT fk_teacher_primary_subject FOREIGN KEY (subject_id) REFERENCES subjects(subject_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS teacher_assignment_subjects (
    assignment_id INT UNSIGNED NOT NULL,
    subject_id INT UNSIGNED NOT NULL,
    PRIMARY KEY (assignment_id, subject_id),
    CONSTRAINT fk_assignment_subject_assignment FOREIGN KEY (assignment_id) REFERENCES teacher_section_assignments(assignment_id) ON DELETE CASCADE,
    CONSTRAINT fk_assignment_subject_catalog FOREIGN KEY (subject_id) REFERENCES subjects(subject_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
