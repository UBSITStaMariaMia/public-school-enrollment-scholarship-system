ALTER TABLE users
    ADD COLUMN IF NOT EXISTS account_number VARCHAR(18) NULL,
    ADD UNIQUE INDEX IF NOT EXISTS uq_users_account_number (account_number);

CREATE TABLE IF NOT EXISTS account_number_sequences (
    issued_on DATE NOT NULL PRIMARY KEY,
    last_number INT UNSIGNED NOT NULL
) ENGINE=InnoDB;
