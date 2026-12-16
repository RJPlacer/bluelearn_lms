-- Schema only. No users, messages, uploads, or seed records.
SET NAMES utf8mb4;

CREATE TABLE `admin_account` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(100) NOT NULL,
  `fname` varchar(100) NOT NULL,
  `mname` varchar(100) NOT NULL,
  `lname` varchar(100) NOT NULL,
  `number` varchar(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `birth_date` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `admin_files` (
  `id` int(11) NOT NULL,
  `image_location` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `announcements` (
  `id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `content` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `bgcolor` (
  `type` varchar(50) NOT NULL,
  `heading` varchar(50) NOT NULL,
  `content` varchar(50) NOT NULL,
  `footer` varchar(50) NOT NULL,
  `sidenav` varchar(50) NOT NULL,
  `article` varchar(50) NOT NULL,
  `labels` varchar(50) NOT NULL,
  `subtitle` varchar(50) NOT NULL,
  `text` varchar(50) NOT NULL,
  `input` varchar(50) NOT NULL,
  `body` varchar(50) NOT NULL,
  `title` varchar(50) NOT NULL,
  `input_txt` varchar(50) NOT NULL,
  `img_border` varchar(50) NOT NULL,
  `filebtn` varchar(50) NOT NULL,
  `submitbtn` varchar(50) NOT NULL,
  `file_txt` varchar(50) NOT NULL,
  `submit_txt` varchar(50) NOT NULL,
  `header_bshadow` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `courses` (
  `id` int(11) NOT NULL,
  `course_name` varchar(100) NOT NULL,
  `course_description` text NOT NULL,
  `course_code` varchar(6) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `teacher_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `enrolled_course` (
  `enrolled_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `teacher_id` int(11) NOT NULL,
  `enrolled_at` datetime NOT NULL DEFAULT current_timestamp(),
  `course_name` varchar(150) NOT NULL,
  `course_desc` varchar(255) NOT NULL,
  `course_id` int(11) NOT NULL,
  `final_grade` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `files` (
  `id` int(11) NOT NULL,
  `username_fk` varchar(50) NOT NULL,
  `role` enum('student','teacher') NOT NULL,
  `image_location` varchar(100) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `final_grades` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `course_id` int(11) NOT NULL,
  `final_grade` decimal(5,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `grades` (
  `id` int(11) NOT NULL,
  `task_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `grade` int(11) NOT NULL,
  `lesson_id` int(11) NOT NULL,
  `course_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `grading_criteria` (
  `id` int(11) NOT NULL,
  `task_id` int(11) NOT NULL,
  `criteria_name` varchar(100) NOT NULL,
  `weight_percentage` decimal(5,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `lessons` (
  `id` int(11) NOT NULL,
  `course_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text NOT NULL,
  `file_path` varchar(255) DEFAULT NULL,
  `deadline` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `lms_logo` (
  `id` int(11) NOT NULL,
  `logo_name` varchar(100) NOT NULL DEFAULT '''BlueLearn''',
  `file_path` varchar(255) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `messages` (
  `id` int(11) NOT NULL,
  `sender_id` int(11) NOT NULL,
  `receiver_id` int(11) NOT NULL,
  `message` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `active_user` tinyint(1) NOT NULL,
  `read_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `pagination_settings` (
  `id` int(11) NOT NULL,
  `teacher_id` int(11) NOT NULL,
  `records_per_page` int(11) DEFAULT 3,
  `sort_order` varchar(10) DEFAULT 'ASC'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `slideshow` (
  `id` int(11) NOT NULL,
  `image_path` varchar(255) NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `system_design` (
  `id` int(11) NOT NULL,
  `header_bg` varchar(20) NOT NULL DEFAULT '#ffffff',
  `left_menu_bg` varchar(20) NOT NULL DEFAULT '#01377D',
  `right_menu_bg` varchar(20) NOT NULL DEFAULT '#ffffff',
  `body_bg` varchar(20) NOT NULL DEFAULT '#ffffff',
  `title_color` varchar(20) NOT NULL DEFAULT '#000000',
  `font_color` varchar(20) NOT NULL DEFAULT '#000000',
  `right_font_color` varchar(20) NOT NULL DEFAULT '#000000',
  `is_auto_slide` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `tasks` (
  `id` int(11) NOT NULL,
  `task_name` varchar(255) NOT NULL,
  `status` enum('locked','unlocked') NOT NULL DEFAULT 'locked',
  `grade` int(11) DEFAULT NULL,
  `total_score` int(11) DEFAULT 100,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `description` text NOT NULL,
  `task_deadline` datetime DEFAULT NULL,
  `course_id` int(11) NOT NULL,
  `file_path` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `task_submissions` (
  `id` int(11) NOT NULL,
  `task_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `file_path` varchar(255) NOT NULL,
  `submitted_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `grade` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(50) NOT NULL,
  `password` varchar(24) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `role` enum('student','teacher') NOT NULL,
  `fname` varchar(50) NOT NULL,
  `mname` varchar(50) NOT NULL,
  `lname` varchar(50) NOT NULL,
  `number` varchar(12) NOT NULL,
  `age` int(11) NOT NULL,
  `gender` enum('Male','Female','N/A') NOT NULL,
  `birth_date` date NOT NULL,
  `verification_code` varchar(6) NOT NULL,
  `is_verified` tinyint(1) NOT NULL,
  `code_created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `reset_token` varchar(255) NOT NULL,
  `token_expiry` datetime DEFAULT NULL,
  `status` enum('blocked','unblocked') DEFAULT 'unblocked',
  `failed_attempts` int(11) DEFAULT 0,
  `is_blocked` tinyint(1) DEFAULT 0,
  `last_failed` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

ALTER TABLE `admin_account`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

ALTER TABLE `admin_files`
  ADD PRIMARY KEY (`id`);

ALTER TABLE `announcements`
  ADD PRIMARY KEY (`id`);

ALTER TABLE `bgcolor`
  ADD PRIMARY KEY (`type`);

ALTER TABLE `courses`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `course_name` (`course_name`),
  ADD KEY `teacher_id_fk` (`teacher_id`);

ALTER TABLE `enrolled_course`
  ADD PRIMARY KEY (`enrolled_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `teacher_id` (`teacher_id`),
  ADD KEY `enrolled_course_id` (`course_id`);

ALTER TABLE `files`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username_fk` (`username_fk`);

ALTER TABLE `final_grades`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `course_id` (`course_id`);

ALTER TABLE `grades`
  ADD PRIMARY KEY (`id`),
  ADD KEY `task_id` (`task_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `grades_ibfk_3` (`lesson_id`),
  ADD KEY `grades_ibfk_4` (`course_id`);

ALTER TABLE `grading_criteria`
  ADD PRIMARY KEY (`id`),
  ADD KEY `task_id` (`task_id`);

ALTER TABLE `lessons`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_course_id` (`course_id`);

ALTER TABLE `lms_logo`
  ADD PRIMARY KEY (`id`);

ALTER TABLE `messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `sender_id_fk` (`sender_id`),
  ADD KEY `receiver_id_fk` (`receiver_id`),
  ADD KEY `idx_bl_messages_unread` (`receiver_id`,`read_at`,`sender_id`);

ALTER TABLE `pagination_settings`
  ADD PRIMARY KEY (`id`),
  ADD KEY `teacher_id` (`teacher_id`);

ALTER TABLE `slideshow`
  ADD PRIMARY KEY (`id`);

ALTER TABLE `system_design`
  ADD PRIMARY KEY (`id`);

ALTER TABLE `tasks`
  ADD PRIMARY KEY (`id`),
  ADD KEY `course_id_fk` (`course_id`);

ALTER TABLE `task_submissions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `task_id` (`task_id`),
  ADD KEY `user_id` (`user_id`);

ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

ALTER TABLE `admin_account`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=1;

ALTER TABLE `admin_files`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `announcements`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=1;

ALTER TABLE `courses`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=1;

ALTER TABLE `enrolled_course`
  MODIFY `enrolled_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=1;

ALTER TABLE `final_grades`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `grades`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `grading_criteria`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=1;

ALTER TABLE `lessons`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=1;

ALTER TABLE `lms_logo`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=1;

ALTER TABLE `messages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=1;

ALTER TABLE `pagination_settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=1;

ALTER TABLE `slideshow`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=1;

ALTER TABLE `system_design`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=1;

ALTER TABLE `tasks`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=1;

ALTER TABLE `task_submissions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=1;

ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=1;

ALTER TABLE `courses`
  ADD CONSTRAINT `teacher_id_fk` FOREIGN KEY (`teacher_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

ALTER TABLE `enrolled_course`
  ADD CONSTRAINT `enrolled_course_id` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `teacher_id` FOREIGN KEY (`teacher_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `user_id` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

ALTER TABLE `files`
  ADD CONSTRAINT `id` FOREIGN KEY (`id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

ALTER TABLE `final_grades`
  ADD CONSTRAINT `final_grades_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `final_grades_ibfk_2` FOREIGN KEY (`course_id`) REFERENCES `enrolled_course` (`course_id`);

ALTER TABLE `grades`
  ADD CONSTRAINT `grades_ibfk_1` FOREIGN KEY (`task_id`) REFERENCES `tasks` (`id`),
  ADD CONSTRAINT `grades_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `grades_ibfk_3` FOREIGN KEY (`lesson_id`) REFERENCES `lessons` (`id`),
  ADD CONSTRAINT `grades_ibfk_4` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`);

ALTER TABLE `grading_criteria`
  ADD CONSTRAINT `grading_criteria_ibfk_1` FOREIGN KEY (`task_id`) REFERENCES `tasks` (`id`);

ALTER TABLE `lessons`
  ADD CONSTRAINT `fk_course_id` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE;

ALTER TABLE `messages`
  ADD CONSTRAINT `receiver_id_fk` FOREIGN KEY (`receiver_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `sender_id_fk` FOREIGN KEY (`sender_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

ALTER TABLE `pagination_settings`
  ADD CONSTRAINT `pagination_settings_ibfk_1` FOREIGN KEY (`teacher_id`) REFERENCES `users` (`id`);

ALTER TABLE `tasks`
  ADD CONSTRAINT `course_id_fk` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

ALTER TABLE `task_submissions`
  ADD CONSTRAINT `task_submissions_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

-- Apply to a backed-up existing development database; NOT executed by the installer.
-- Existing plaintext or truncated password hashes must be reset, never accepted as passwords.
ALTER TABLE `users` MODIFY `password` VARCHAR(255) NOT NULL;
ALTER TABLE `admin_account` MODIFY `password` VARCHAR(255) NOT NULL;
ALTER TABLE `users` MODIFY `verification_code` VARCHAR(6) NULL;
ALTER TABLE `users` MODIFY `is_verified` TINYINT(1) NOT NULL DEFAULT 0;
ALTER TABLE `users` MODIFY `reset_token` VARCHAR(255) NOT NULL DEFAULT '';

-- 002_a1_2b
-- Back up the database first. Apply AFTER migration 001. Run only once.
ALTER TABLE `users` MODIFY `verification_code` VARCHAR(64) NULL;
ALTER TABLE `users` MODIFY `birth_date` DATE NULL;
ALTER TABLE `users` MODIFY `number` VARCHAR(20) NOT NULL;
-- Existing short verification codes are no longer accepted; users can request a new code.

-- 003_a1_3c2
-- A1.3c2: run once on an existing database AFTER 001 and 002.
-- Back up the database first. Existing announcements remain visible and unassigned.
ALTER TABLE `announcements`
  ADD COLUMN `author_teacher_id` INT(11) NULL DEFAULT NULL,
  ADD INDEX `idx_announcements_author` (`author_teacher_id`),
  ADD CONSTRAINT `fk_announcements_author` FOREIGN KEY (`author_teacher_id`)
    REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

-- 004_a1_3c3
-- Existing administrators must be activated with the CLI password reset tool.
ALTER TABLE admin_account
  ADD COLUMN login_ready TINYINT(1) NOT NULL DEFAULT 0,
  ADD COLUMN failed_attempts INT UNSIGNED NOT NULL DEFAULT 0,
  ADD COLUMN last_failed DATETIME NULL DEFAULT NULL;

-- C1.2: self-reported lesson completion; no backfill or grade changes.
CREATE TABLE IF NOT EXISTS lesson_completion (
    user_id INT NOT NULL,
    lesson_id INT NOT NULL,
    completed_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, lesson_id),
    KEY bl_lc_lesson (lesson_id),
    CONSTRAINT bl_lc_user_fk FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT bl_lc_lesson_fk FOREIGN KEY (lesson_id) REFERENCES lessons(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- C1.3: course-scoped question banks, immutable published quizzes and ungraded attempts.
CREATE TABLE IF NOT EXISTS quiz_bank_questions (
 id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
 course_id INT NOT NULL,
 prompt VARCHAR(1000) NOT NULL,
 option_a VARCHAR(500) NOT NULL, option_b VARCHAR(500) NOT NULL,
 option_c VARCHAR(500) NOT NULL, option_d VARCHAR(500) NOT NULL,
 correct_option CHAR(1) NOT NULL,
 CONSTRAINT bl_qbank_course FOREIGN KEY(course_id) REFERENCES courses(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
CREATE TABLE IF NOT EXISTS quizzes (
 id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
 course_id INT NOT NULL,
 title VARCHAR(150) NOT NULL,
 published_at DATETIME DEFAULT NULL,
 CONSTRAINT bl_quiz_course FOREIGN KEY(course_id) REFERENCES courses(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
CREATE TABLE IF NOT EXISTS quiz_questions (
 id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
 quiz_id INT NOT NULL, bank_id INT NULL DEFAULT NULL,
 prompt VARCHAR(1000) NOT NULL,
 option_a VARCHAR(500) NOT NULL, option_b VARCHAR(500) NOT NULL,
 option_c VARCHAR(500) NOT NULL, option_d VARCHAR(500) NOT NULL,
 correct_option CHAR(1) NOT NULL,
 UNIQUE KEY bl_qq_unique (quiz_id,bank_id),
 CONSTRAINT bl_qq_quiz FOREIGN KEY(quiz_id) REFERENCES quizzes(id) ON DELETE RESTRICT,
 CONSTRAINT bl_qq_bank FOREIGN KEY(bank_id) REFERENCES quiz_bank_questions(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
CREATE TABLE IF NOT EXISTS quiz_attempts (
 id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
 quiz_id INT NOT NULL, user_id INT NOT NULL,
 submitted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY bl_qa_unique (quiz_id,user_id),
 CONSTRAINT bl_qa_quiz FOREIGN KEY(quiz_id) REFERENCES quizzes(id) ON DELETE RESTRICT,
 CONSTRAINT bl_qa_student FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
CREATE TABLE IF NOT EXISTS quiz_answers (
 attempt_id INT NOT NULL, question_id INT NOT NULL, selected_option CHAR(1) NOT NULL,
 PRIMARY KEY(attempt_id,question_id),
 CONSTRAINT bl_qans_attempt FOREIGN KEY(attempt_id) REFERENCES quiz_attempts(id) ON DELETE RESTRICT,
 CONSTRAINT bl_qans_question FOREIGN KEY(question_id) REFERENCES quiz_questions(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- C1.5: append-only assignment feedback, associated with existing submissions.
CREATE TABLE IF NOT EXISTS assignment_feedback (
 id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
 submission_id INT NOT NULL,
 teacher_id INT NOT NULL,
 feedback_text TEXT NOT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 KEY bl_af_history (submission_id,id),
 CONSTRAINT bl_af_submission FOREIGN KEY(submission_id) REFERENCES task_submissions(id) ON DELETE RESTRICT,
 CONSTRAINT bl_af_teacher FOREIGN KEY(teacher_id) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- C1.8: course organization metadata only; existing lessons, tasks and quizzes are unchanged.
CREATE TABLE IF NOT EXISTS course_modules (
 id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
 course_id INT NOT NULL,
 title VARCHAR(150) NOT NULL,
 published TINYINT NOT NULL DEFAULT 0,
 position INT NOT NULL,
 KEY bl_cm_order (course_id,position,id),
 CONSTRAINT bl_cm_course FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
CREATE TABLE IF NOT EXISTS course_module_items (
 id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
 module_id INT NOT NULL,
 lesson_id INT DEFAULT NULL,
 task_id INT DEFAULT NULL,
 quiz_id INT DEFAULT NULL,
 position INT NOT NULL,
 UNIQUE KEY bl_cmi_lesson (lesson_id),
 UNIQUE KEY bl_cmi_task (task_id),
 UNIQUE KEY bl_cmi_quiz (quiz_id),
 KEY bl_cmi_order (module_id,position,id),
 CONSTRAINT bl_cmi_module FOREIGN KEY (module_id) REFERENCES course_modules(id) ON DELETE CASCADE,
 CONSTRAINT bl_cmi_lesson_fk FOREIGN KEY (lesson_id) REFERENCES lessons(id) ON DELETE CASCADE,
 CONSTRAINT bl_cmi_task_fk FOREIGN KEY (task_id) REFERENCES tasks(id) ON DELETE CASCADE,
 CONSTRAINT bl_cmi_quiz_fk FOREIGN KEY (quiz_id) REFERENCES quizzes(id) ON DELETE CASCADE,
 CONSTRAINT bl_cmi_kind CHECK ((lesson_id IS NOT NULL AND task_id IS NULL AND quiz_id IS NULL) OR (lesson_id IS NULL AND task_id IS NOT NULL AND quiz_id IS NULL) OR (lesson_id IS NULL AND task_id IS NULL AND quiz_id IS NOT NULL))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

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

-- Additive and safe to rerun. Existing academic records are unchanged.
CREATE TABLE IF NOT EXISTS submission_review_versions (
    submission_id INT NOT NULL PRIMARY KEY,
    version INT UNSIGNED NOT NULL,
    FOREIGN KEY (submission_id) REFERENCES task_submissions(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS portal_notices (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    recipient_id INT NOT NULL,
    course_id INT NULL,
    kind VARCHAR(30) NOT NULL,
    item_id INT NOT NULL,
    event_key VARCHAR(100) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    read_at DATETIME NULL,
    UNIQUE KEY uq_portal_notice_event (recipient_id, event_key),
    KEY ix_portal_notice_inbox (recipient_id, read_at, id),
    FOREIGN KEY (recipient_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS lesson_task_links (
    lesson_id INT NOT NULL PRIMARY KEY,
    task_id INT NOT NULL,
    FOREIGN KEY (lesson_id) REFERENCES lessons(id) ON DELETE CASCADE,
    FOREIGN KEY (task_id) REFERENCES tasks(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS portal_save_requests (
    actor_id INT NOT NULL,
    action_name VARCHAR(24) NOT NULL,
    request_key CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (actor_id, action_name, request_key),
    FOREIGN KEY (actor_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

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
