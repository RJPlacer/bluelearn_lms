<?php
require_once dirname(__DIR__).'/app/Support/SubmissionRoute.php';
bl_legacy_review_route('teacher','review_submissions.php',['submission_id'=>['submission_id'],'student_id'=>['chosen_id','student_id','user_id'],'task_id'=>['task_id'],'course_id'=>['course_id','chosen_course']]);
