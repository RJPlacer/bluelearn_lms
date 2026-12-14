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
 quiz_id INT NOT NULL, bank_id INT NOT NULL,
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
