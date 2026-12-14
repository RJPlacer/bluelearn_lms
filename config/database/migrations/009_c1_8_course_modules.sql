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
