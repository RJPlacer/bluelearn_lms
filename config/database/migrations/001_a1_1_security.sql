-- Apply to a backed-up existing development database; NOT executed by the installer.
-- Existing plaintext or truncated password hashes must be reset, never accepted as passwords.
ALTER TABLE `users` MODIFY `password` VARCHAR(255) NOT NULL;
ALTER TABLE `admin_account` MODIFY `password` VARCHAR(255) NOT NULL;
-- Migration 002 widens this field. Preserve that width when replaying 001.
SET @bluelearn_ddl = IF(EXISTS (SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users'
    AND COLUMN_NAME = 'verification_code' AND CHARACTER_MAXIMUM_LENGTH > 6),
  'DO 0', 'ALTER TABLE `users` MODIFY `verification_code` VARCHAR(6) NULL');
PREPARE bluelearn_migration FROM @bluelearn_ddl;
EXECUTE bluelearn_migration;
DEALLOCATE PREPARE bluelearn_migration;
ALTER TABLE `users` MODIFY `is_verified` TINYINT(1) NOT NULL DEFAULT 0;
ALTER TABLE `users` MODIFY `reset_token` VARCHAR(255) NOT NULL DEFAULT '';
