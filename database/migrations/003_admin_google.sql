CREATE TABLE IF NOT EXISTS admin_google_accounts (
    user_id BIGINT UNSIGNED NOT NULL PRIMARY KEY,
    google_sub VARBINARY(255) NOT NULL UNIQUE,
    google_email VARCHAR(254) NOT NULL,
    CONSTRAINT fk_admin_google_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
