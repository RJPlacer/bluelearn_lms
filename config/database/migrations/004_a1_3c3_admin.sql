-- Existing administrators must be activated with the CLI password reset tool.
-- Add each missing schema object so a partial import can be resumed.
SET @bluelearn_alter = CONCAT_WS(', ',
  IF(EXISTS (SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'admin_account'
      AND COLUMN_NAME = 'login_ready'),
    NULL, 'ADD COLUMN login_ready TINYINT(1) NOT NULL DEFAULT 0'),
  IF(EXISTS (SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'admin_account'
      AND COLUMN_NAME = 'failed_attempts'),
    NULL, 'ADD COLUMN failed_attempts INT UNSIGNED NOT NULL DEFAULT 0'),
  IF(EXISTS (SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'admin_account'
      AND COLUMN_NAME = 'last_failed'),
    NULL, 'ADD COLUMN last_failed DATETIME NULL DEFAULT NULL')
);
SET @bluelearn_ddl = IF(@bluelearn_alter = '', 'DO 0',
  CONCAT('ALTER TABLE `admin_account` ', @bluelearn_alter));
PREPARE bluelearn_migration FROM @bluelearn_ddl;
EXECUTE bluelearn_migration;
DEALLOCATE PREPARE bluelearn_migration;
