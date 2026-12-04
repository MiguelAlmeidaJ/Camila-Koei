ALTER TABLE users MODIFY COLUMN role ENUM('customer', 'admin', 'dev') NOT NULL DEFAULT 'customer';

SET @sql = IF(EXISTS(
    SELECT 1 FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'admin_session_version'
), 'SELECT 1', 'ALTER TABLE users ADD COLUMN admin_session_version INT UNSIGNED NOT NULL DEFAULT 1 AFTER active');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Mantenha os eventos de auditoria de usuários excluídos.
SET @sql = IF(EXISTS(
    SELECT 1 FROM information_schema.REFERENTIAL_CONSTRAINTS
    WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'admin_audit_log'
        AND CONSTRAINT_NAME = 'fk_audit_admin' AND DELETE_RULE <> 'SET NULL'
), 'ALTER TABLE admin_audit_log DROP FOREIGN KEY fk_audit_admin', 'SELECT 1');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @sql = IF(EXISTS(
    SELECT 1 FROM information_schema.REFERENTIAL_CONSTRAINTS
    WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'admin_audit_log' AND CONSTRAINT_NAME = 'fk_audit_admin'
), 'SELECT 1', 'ALTER TABLE admin_audit_log MODIFY COLUMN admin_user_id BIGINT UNSIGNED NULL,
    ADD CONSTRAINT fk_audit_admin FOREIGN KEY (admin_user_id) REFERENCES users(id) ON DELETE SET NULL');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
