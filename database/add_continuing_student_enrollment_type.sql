ALTER TABLE enrollment_applications
    MODIFY COLUMN enrollment_type ENUM('Incoming Grade 7', 'Returning', 'Transferee', 'Continuing Student') NOT NULL;
