-- Apply to a backed-up existing development database; NOT executed by the installer.
-- Existing plaintext or truncated password hashes must be reset, never accepted as passwords.
ALTER TABLE `users` MODIFY `password` VARCHAR(255) NOT NULL;
ALTER TABLE `admin_account` MODIFY `password` VARCHAR(255) NOT NULL;
ALTER TABLE `users` MODIFY `verification_code` VARCHAR(6) NULL;
ALTER TABLE `users` MODIFY `is_verified` TINYINT(1) NOT NULL DEFAULT 0;
ALTER TABLE `users` MODIFY `reset_token` VARCHAR(255) NOT NULL DEFAULT '';
