<?php
require_once dirname(__DIR__).'/app/Support/SubmissionRoute.php';
$target = isset($_GET['task_id'])?'edit_task.php':'teacher_courses.php';
bl_legacy_review_route('teacher',$target,['task_id'=>['task_id']]);
