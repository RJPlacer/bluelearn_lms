<?php
// BlueLearn B3: shared presentation, never directly accessible over HTTP.
if (!isset($me,$portalRole,$portalDirectory,$portalCourses,$portalAnnouncements,$totalCourses,$currentPage,$totalPages) || !function_exists('bl_auth_csrf') || ($me['role']??null)!==$portalRole || !in_array($portalRole,['teacher','student'],true)) {http_response_code(403);exit('Forbidden');}
$teacher=$portalRole==='teacher';
$e=static fn($v): string => htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
$home=$teacher?'teacher_home.php':'home.php';
$links=$teacher?[
 ['teacher_home.php','Overview'],['teacher_courses.php','Courses'],['teacher_content.php','Content management'],['teacher_quizzes.php','Quizzes'],['teacher_calendar.php','Academic calendar'],['teacher_resources.php','Learning resources'],['teacher_modules.php','Learning paths'],['teacher_notifications.php','Notifications'],['teacher_feedback.php','Assignment feedback'],['view_students.php','Students'],['teacher_grade_courses.php','Grades'],['grading_criteria.php','Grading criteria'],['teacher_message.php','Messages'],['announcements.php','Announcements'],['edit_customer_page.php','Course list preferences']
]:[['home.php','Overview'],['student_enrolled_courses.php','My courses'],['student_planner.php','Learning planner'],['student_calendar.php','Academic calendar'],['student_resources.php','Learning resources'],['student_modules.php','Learning paths'],['student_notifications.php','Notifications'],['student_progress.php','Learning progress'],['student_quizzes.php','Quizzes'],['student_feedback.php','Assignment feedback'],['student_view_score.php','My grades'],['message.php','Messages']];
$current=$portalDirectory?'student_enrolled_courses.php':$home;
$title=$portalDirectory?'My courses':($teacher?'Teacher dashboard':'Student dashboard');
$tasks=[
    ['teacher_courses.php','Courses','Create and manage courses, lessons and tasks.'],
    ['view_students.php','Students','View students enrolled in your courses.'],
    ['teacher_grade_courses.php','Grades','Review submissions and record grades.'],
    ['grading_criteria.php','Grading criteria','Manage course assessment criteria.'],
    ['teacher_message.php','Messages','Communicate with your students.'],
    ['announcements.php','Announcements','Manage school announcements.'],
    ['edit_customer_page.php','Course list preferences','Adjust your course list display.'],
];
?>
<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?= $e($title) ?> | BlueLearn</title><link rel="stylesheet" href="../css/bluelearn-ui.css"><link rel="stylesheet" href="../css/portal-overview.css"><link rel="stylesheet" href="../css/visual-system.css"><script src="../js/visual-system.js" defer></script></head>
<body class="bl-ui bl-portal">
<a class="bl-skip" href="#main">Skip to content</a>
<div class="bl-portal-layout"><?php require_once __DIR__.'/PortalChrome.php'; bl_visual_sidebar($teacher?'teacher':'student',$current); ?>
<div class="bl-portal-main"><?php bl_visual_topbar($teacher?'teacher':'student',$current,(string)($me['username']??'Account')); ?>
<main id="main" tabindex="-1" class="bl-portal-content">
<div class="bl-portal-intro"><div><p class="bl-eyebrow bl-muted"><?= $teacher?'Teacher workspace':'Your learning workspace' ?></p><h1><?= $e($title) ?></h1><p class="bl-muted">Welcome, <?= $e($me['fname']??$me['username']??'') ?>. <?= $teacher?'Manage your teaching activities.':'Access your courses and school updates.' ?></p></div><?php if(!$teacher): ?><a class="bl-button bl-button-secondary" href="#enroll">Enroll in a course</a><?php endif; ?></div>
<?php if(!$teacher): ?>
<?php bl_course_notice_html(); ?>
<section class="bl-card bl-enroll" id="enroll"><div><h2>Join a course</h2><p class="bl-muted">Enter the course code provided by your teacher.</p></div><form action="enroll_course.php" method="post"><input type="hidden" name="csrf_token" value="<?= $e(bl_auth_csrf()) ?>"><div class="bl-field"><label for="course_code">Course code</label><input type="text" name="course_code" id="course_code" required></div><button class="bl-button" type="submit">Enroll</button></form></section>
<section class="bl-portal-section" aria-labelledby="courses-title"><div class="bl-portal-section-head"><div><h2 id="courses-title">Your enrolled courses</h2><p class="bl-muted"><?= $totalCourses ?> enrollment<?= $totalCourses===1?'':'s' ?></p></div><?php if(!$portalDirectory): ?><a href="student_enrolled_courses.php">View all courses &rarr;</a><?php endif; ?></div>
<?php if(!$portalCourses): ?><div class="bl-card"><h3>No courses yet</h3><p class="bl-muted">Join a course using your teacher's course code.</p></div><?php else: ?><div class="bl-grid bl-course-grid"><?php foreach($portalCourses as $course): ?><article class="bl-card bl-course-card"><span class="bl-eyebrow bl-muted">Course</span><h3><?= $e($course['course_name']) ?></h3><p><?= $e($course['course_desc']) ?></p><a class="bl-button bl-button-secondary" href="student_tasks.php?course_id=<?= (int)$course['course_id'] ?>">Open course &rarr;</a></article><?php endforeach; ?></div><?php endif; ?>
<?php if($totalPages>1): ?><nav class="bl-actions bl-portal-pagination" aria-label="Course pages"><?php if($currentPage>1): ?><a class="bl-button bl-button-secondary" href="?page=<?= $currentPage-1 ?>">Previous</a><?php endif; ?><span>Page <?= $currentPage ?> of <?= $totalPages ?></span><?php if($currentPage<$totalPages): ?><a class="bl-button bl-button-secondary" href="?page=<?= $currentPage+1 ?>">Next</a><?php endif; ?></nav><?php endif; ?></section>
<?php else: ?>
<section aria-labelledby="work-title">
    <h2 id="work-title">Teaching tools</h2>
    <div class="bl-grid bl-tool-grid">
        <?php foreach($tasks as [$url,$label,$desc]): ?>
        <a class="bl-card bl-tool-card" href="<?= $e($url) ?>">
            <span class="bl-tool-icon" aria-hidden="true"><?= bl_visual_icon(bl_visual_route_icon($label)) ?></span>
            <h3><?= $e($label) ?></h3>
            <p><?= $e($desc) ?></p>
            <span class="bl-tool-action" aria-hidden="true">Open &rarr;</span>
        </a>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>
<?php if(!$portalDirectory): ?><section class="bl-portal-section" aria-labelledby="announcement-title"><div class="bl-portal-section-head"><h2 id="announcement-title">School announcements</h2><?php if($teacher): ?><a href="announcements.php" class="bl-button bl-button-secondary"><?= bl_visual_icon(bl_visual_route_icon('Announcements')) ?> Manage announcements</a><?php endif; ?></div><div class="bl-announcements"><?php if(!$portalAnnouncements): ?><div class="bl-card"><p>No announcements available at the moment.</p></div><?php else: foreach($portalAnnouncements as $item): ?><article class="bl-card"><h3><?= $e($item['title']) ?></h3><p class="bl-muted bl-announcement-date"><?= $e($item['created_at']) ?></p><p class="bl-announcement-text"><?= nl2br($e($item['content'])) ?></p></article><?php endforeach; endif; ?></div></section><?php endif; ?>
</main></div></div></body></html>
