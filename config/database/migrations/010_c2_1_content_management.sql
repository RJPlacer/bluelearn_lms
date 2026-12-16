-- C2.1: preserve existing learner availability; new drafts are explicitly created by application code.
-- Check each column and index so a partially applied migration can be resumed.
SET @bluelearn_alter = CONCAT_WS(', ',
  IF(EXISTS (SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'courses'
      AND COLUMN_NAME = 'objectives'),
    NULL, 'ADD COLUMN objectives TEXT NULL'),
  IF(EXISTS (SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'courses'
      AND COLUMN_NAME = 'learning_outcomes'),
    NULL, 'ADD COLUMN learning_outcomes TEXT NULL'),
  IF(EXISTS (SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'courses'
      AND COLUMN_NAME = 'archived_at'),
    NULL, 'ADD COLUMN archived_at DATETIME NULL'),
  IF(EXISTS (SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'courses'
      AND COLUMN_NAME = 'updated_at'),
    NULL, 'ADD COLUMN updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP')
);
SET @bluelearn_ddl = IF(@bluelearn_alter = '', 'DO 0',
  CONCAT('ALTER TABLE `courses` ', @bluelearn_alter));
PREPARE bluelearn_migration FROM @bluelearn_ddl;
EXECUTE bluelearn_migration;
DEALLOCATE PREPARE bluelearn_migration;

SET @bluelearn_alter = CONCAT_WS(', ',
  IF(EXISTS (SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'lessons'
      AND COLUMN_NAME = 'published'),
    NULL, 'ADD COLUMN published TINYINT NOT NULL DEFAULT 1'),
  IF(EXISTS (SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'lessons'
      AND COLUMN_NAME = 'content_position'),
    NULL, 'ADD COLUMN content_position INT NOT NULL DEFAULT 0'),
  IF(EXISTS (SELECT 1 FROM INFORMATION_SCHEMA.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'lessons'
      AND INDEX_NAME = 'bl_lesson_publication'),
    NULL, 'ADD KEY bl_lesson_publication (course_id,published,content_position,id)')
);
SET @bluelearn_ddl = IF(@bluelearn_alter = '', 'DO 0',
  CONCAT('ALTER TABLE `lessons` ', @bluelearn_alter));
PREPARE bluelearn_migration FROM @bluelearn_ddl;
EXECUTE bluelearn_migration;
DEALLOCATE PREPARE bluelearn_migration;

SET @bluelearn_alter = CONCAT_WS(', ',
  IF(EXISTS (SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tasks'
      AND COLUMN_NAME = 'published'),
    NULL, 'ADD COLUMN published TINYINT NOT NULL DEFAULT 1'),
  IF(EXISTS (SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tasks'
      AND COLUMN_NAME = 'content_position'),
    NULL, 'ADD COLUMN content_position INT NOT NULL DEFAULT 0'),
  IF(EXISTS (SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tasks'
      AND COLUMN_NAME = 'updated_at'),
    NULL, 'ADD COLUMN updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP'),
  IF(EXISTS (SELECT 1 FROM INFORMATION_SCHEMA.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tasks'
      AND INDEX_NAME = 'bl_task_publication'),
    NULL, 'ADD KEY bl_task_publication (course_id,published,content_position,id)')
);
SET @bluelearn_ddl = IF(@bluelearn_alter = '', 'DO 0',
  CONCAT('ALTER TABLE `tasks` ', @bluelearn_alter));
PREPARE bluelearn_migration FROM @bluelearn_ddl;
EXECUTE bluelearn_migration;
DEALLOCATE PREPARE bluelearn_migration;

SET @bluelearn_alter = CONCAT_WS(', ',
  IF(EXISTS (SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'quizzes'
      AND COLUMN_NAME = 'content_position'),
    NULL, 'ADD COLUMN content_position INT NOT NULL DEFAULT 0'),
  IF(EXISTS (SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'quizzes'
      AND COLUMN_NAME = 'updated_at'),
    NULL, 'ADD COLUMN updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP')
);
SET @bluelearn_ddl = IF(@bluelearn_alter = '', 'DO 0',
  CONCAT('ALTER TABLE `quizzes` ', @bluelearn_alter));
PREPARE bluelearn_migration FROM @bluelearn_ddl;
EXECUTE bluelearn_migration;
DEALLOCATE PREPARE bluelearn_migration;

SET @bluelearn_alter = CONCAT_WS(', ',
  IF(EXISTS (SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'course_modules'
      AND COLUMN_NAME = 'updated_at'),
    NULL, 'ADD COLUMN updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP')
);
SET @bluelearn_ddl = IF(@bluelearn_alter = '', 'DO 0',
  CONCAT('ALTER TABLE `course_modules` ', @bluelearn_alter));
PREPARE bluelearn_migration FROM @bluelearn_ddl;
EXECUTE bluelearn_migration;
DEALLOCATE PREPARE bluelearn_migration;
CREATE TABLE IF NOT EXISTS course_content_revisions (
 id BIGINT NOT NULL AUTO_INCREMENT PRIMARY KEY,
 course_id INT NOT NULL, actor_id INT NOT NULL,
 kind VARCHAR(12) NOT NULL, item_id INT NOT NULL, action VARCHAR(24) NOT NULL,
 snapshot LONGTEXT NOT NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 KEY bl_ccr_history (course_id,kind,item_id,id),
 CONSTRAINT bl_ccr_course FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
