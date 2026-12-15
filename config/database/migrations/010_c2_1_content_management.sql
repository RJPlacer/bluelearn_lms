-- C2.1: preserve existing learner availability; new drafts are explicitly created by application code.
ALTER TABLE courses ADD COLUMN objectives TEXT NULL, ADD COLUMN learning_outcomes TEXT NULL,
 ADD COLUMN archived_at DATETIME NULL, ADD COLUMN updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP;
ALTER TABLE lessons ADD COLUMN published TINYINT NOT NULL DEFAULT 1, ADD COLUMN content_position INT NOT NULL DEFAULT 0,
 ADD KEY bl_lesson_publication (course_id,published,content_position,id);
ALTER TABLE tasks ADD COLUMN published TINYINT NOT NULL DEFAULT 1, ADD COLUMN content_position INT NOT NULL DEFAULT 0,
 ADD COLUMN updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 ADD KEY bl_task_publication (course_id,published,content_position,id);
ALTER TABLE quizzes ADD COLUMN content_position INT NOT NULL DEFAULT 0,
 ADD COLUMN updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP;
ALTER TABLE course_modules ADD COLUMN updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP;
CREATE TABLE course_content_revisions (
 id BIGINT NOT NULL AUTO_INCREMENT PRIMARY KEY,
 course_id INT NOT NULL, actor_id INT NOT NULL,
 kind VARCHAR(12) NOT NULL, item_id INT NOT NULL, action VARCHAR(24) NOT NULL,
 snapshot LONGTEXT NOT NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 KEY bl_ccr_history (course_id,kind,item_id,id),
 CONSTRAINT bl_ccr_course FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
