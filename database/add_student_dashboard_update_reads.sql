CREATE TABLE IF NOT EXISTS student_dashboard_update_reads (
    student_id INT UNSIGNED NOT NULL,
    update_slot VARCHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    seen_version CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    PRIMARY KEY (student_id, update_slot),
    FOREIGN KEY (student_id) REFERENCES students (student_id) ON DELETE CASCADE
) ENGINE=InnoDB;
