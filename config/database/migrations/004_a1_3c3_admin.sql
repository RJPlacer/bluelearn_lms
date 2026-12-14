-- Existing administrators must be activated with the CLI password reset tool.
ALTER TABLE admin_account
  ADD COLUMN login_ready TINYINT(1) NOT NULL DEFAULT 0,
  ADD COLUMN failed_attempts INT UNSIGNED NOT NULL DEFAULT 0,
  ADD COLUMN last_failed DATETIME NULL DEFAULT NULL;
