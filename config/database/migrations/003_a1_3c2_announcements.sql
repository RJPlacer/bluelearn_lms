-- A1.3c2: run once on an existing database AFTER 001 and 002.
-- Back up the database first. Existing announcements remain visible and unassigned.
ALTER TABLE `announcements`
  ADD COLUMN `author_teacher_id` INT(11) NULL DEFAULT NULL,
  ADD INDEX `idx_announcements_author` (`author_teacher_id`),
  ADD CONSTRAINT `fk_announcements_author` FOREIGN KEY (`author_teacher_id`)
    REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;
