-- Existing announcements remain visible and unassigned. Apply after 001 and 002.
-- Add each missing schema object so a partial import can be resumed.
SET @bluelearn_alter = CONCAT_WS(', ',
  IF(EXISTS (SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'announcements'
      AND COLUMN_NAME = 'author_teacher_id'),
    NULL, 'ADD COLUMN `author_teacher_id` INT(11) NULL DEFAULT NULL'),
  IF(EXISTS (SELECT 1 FROM INFORMATION_SCHEMA.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'announcements'
      AND INDEX_NAME = 'idx_announcements_author'),
    NULL, 'ADD INDEX `idx_announcements_author` (`author_teacher_id`)'),
  IF(EXISTS (SELECT 1 FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS
    WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'announcements'
      AND CONSTRAINT_NAME = 'fk_announcements_author' AND CONSTRAINT_TYPE = 'FOREIGN KEY'),
    NULL, 'ADD CONSTRAINT `fk_announcements_author` FOREIGN KEY (`author_teacher_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE')
);
SET @bluelearn_ddl = IF(@bluelearn_alter = '', 'DO 0',
  CONCAT('ALTER TABLE `announcements` ', @bluelearn_alter));
PREPARE bluelearn_migration FROM @bluelearn_ddl;
EXECUTE bluelearn_migration;
DEALLOCATE PREPARE bluelearn_migration;
