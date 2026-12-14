-- Back up the database first. Apply AFTER migration 001. Run only once.
ALTER TABLE `users` MODIFY `verification_code` VARCHAR(64) NULL;
ALTER TABLE `users` MODIFY `birth_date` DATE NULL;
ALTER TABLE `users` MODIFY `number` VARCHAR(20) NOT NULL;
-- Existing short verification codes are no longer accepted; users can request a new code.
