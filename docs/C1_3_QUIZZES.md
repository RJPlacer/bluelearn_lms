# C1.3 — Online quizzes and question bank

Install C1.1 and C1.2 first. Back up lmsdb before importing migration 007. No installer database/Git writes. A missing migration makes the quiz workspace unavailable; existing pages are unaffected.

Teacher: select an owned course, create a question bank entry (four distinct choices, one correct), create a draft quiz, copy questions from the bank, remove unwanted draft copies, and confirm publication. A published quiz is immutable; copied questions preserve their original choices. Limits: 100 bank entries and 100 quizzes per course, 30 questions per quiz. Bank entries are immutable; there is no bank edit/delete or quiz delete yet. Student: select an enrolled course, choose a published quiz, answer all questions and confirm one submission. No timer, due dates, retakes, automatic scoring, result review or integration into final grades in C1.3. C1.4 will introduce scoring. Teachers see counts, not individual answers yet.

Foreign keys restrict deletion of courses, quizzes, users with quiz attempts, and referenced questions to protect academic records. No destructive changes or backfills. Existing empty-course deletion may report a generic failure for a course containing quizzes or bank entries.

Verify separate teachers/students, unauthorized course/quiz IDs, draft exclusion, CSRF rejection, correct-answer absence from student HTML, duplicate attempt, malformed answer map, publication immutability, and MySQL transaction rollback. The supplied tests use PHP and SQLite fixtures, not live MySQL. Test actual Apache/MySQL and mobile layouts before acceptance.
