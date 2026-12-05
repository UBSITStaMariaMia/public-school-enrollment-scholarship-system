CREATE TABLE IF NOT EXISTS announcement_reads (
    user_id INT UNSIGNED NOT NULL,
    announcement_id INT UNSIGNED NOT NULL,
    seen_publish_date DATETIME NOT NULL,
    PRIMARY KEY (user_id, announcement_id),
    FOREIGN KEY (user_id) REFERENCES users (user_id) ON DELETE CASCADE,
    FOREIGN KEY (announcement_id) REFERENCES announcements (announcement_id) ON DELETE CASCADE
) ENGINE=InnoDB;
