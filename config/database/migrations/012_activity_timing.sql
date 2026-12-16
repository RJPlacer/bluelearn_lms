-- Optional quiz deadlines and time limits, and estimated activity durations.

SET @bluelearn_alter = CONCAT_WS(', ',
  IF(EXISTS (SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'quizzes'
      AND COLUMN_NAME = 'deadline'),
    NULL, 'ADD COLUMN deadline DATETIME NULL'),
  IF(EXISTS (SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'quizzes'
      AND COLUMN_NAME = 'duration_minutes'),
    NULL, 'ADD COLUMN duration_minutes SMALLINT UNSIGNED NULL')
);
SET @bluelearn_ddl = IF(@bluelearn_alter = '', 'DO 0', CONCAT('ALTER TABLE quizzes ', @bluelearn_alter));
PREPARE bluelearn_migration FROM @bluelearn_ddl;
EXECUTE bluelearn_migration;
DEALLOCATE PREPARE bluelearn_migration;

SET @bluelearn_alter = CONCAT_WS(', ',
  IF(EXISTS (SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'lessons'
      AND COLUMN_NAME = 'duration_minutes'),
    NULL, 'ADD COLUMN duration_minutes SMALLINT UNSIGNED NULL')
);
SET @bluelearn_ddl = IF(@bluelearn_alter = '', 'DO 0', CONCAT('ALTER TABLE lessons ', @bluelearn_alter));
PREPARE bluelearn_migration FROM @bluelearn_ddl;
EXECUTE bluelearn_migration;
DEALLOCATE PREPARE bluelearn_migration;

SET @bluelearn_alter = CONCAT_WS(', ',
  IF(EXISTS (SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tasks'
      AND COLUMN_NAME = 'duration_minutes'),
    NULL, 'ADD COLUMN duration_minutes SMALLINT UNSIGNED NULL')
);
SET @bluelearn_ddl = IF(@bluelearn_alter = '', 'DO 0', CONCAT('ALTER TABLE tasks ', @bluelearn_alter));
PREPARE bluelearn_migration FROM @bluelearn_ddl;
EXECUTE bluelearn_migration;
DEALLOCATE PREPARE bluelearn_migration;

CREATE TABLE IF NOT EXISTS quiz_timed_starts (
    quiz_id INT NOT NULL,
    user_id INT NOT NULL,
    expires_at DATETIME NOT NULL,
    PRIMARY KEY (quiz_id,user_id),
    KEY bl_qts_student (user_id),
    CONSTRAINT bl_qts_quiz FOREIGN KEY (quiz_id) REFERENCES quizzes(id) ON DELETE CASCADE,
    CONSTRAINT bl_qts_student FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
