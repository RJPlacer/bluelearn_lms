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
