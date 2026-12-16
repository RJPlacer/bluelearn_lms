-- Questions written in a quiz draft do not need a saved question bank entry.
ALTER TABLE quiz_questions MODIFY COLUMN bank_id INT NULL DEFAULT NULL;
