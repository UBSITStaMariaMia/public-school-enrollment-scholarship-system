ALTER TABLE enrollment_documents
    ADD COLUMN IF NOT EXISTS student_ready_for_review TINYINT(1) NOT NULL DEFAULT 0;

ALTER TABLE scholarship_applications
    ADD COLUMN IF NOT EXISTS student_message VARCHAR(500) DEFAULT NULL;
