<?php
require_once __DIR__.'/backend_security.php';
bl_auth_session();
require __DIR__.'/connection.php';
$me=bl_session_guard($conn,'teacher');
$directory=bl_backend_directory($conn,(int)$me['id']);
require dirname(__DIR__).'/app/Views/TeacherPage.php';
bl_teacher_page_start('view_students.php',$me['username'],'Students','View students enrolled in your courses and access their grades.');
$studentCount=count(array_unique(array_column($directory,'id')));
$courseCount=count(array_unique(array_column($directory,'course_id')));
?>
<div class="bl-teacher-metrics">
    <div class="bl-card"><span class="bl-muted">Students</span><div class="bl-metric"><?= $studentCount ?></div></div>
    <div class="bl-card"><span class="bl-muted">Courses represented</span><div class="bl-metric"><?= $courseCount ?></div></div>
    <div class="bl-card"><span class="bl-muted">Enrollments</span><div class="bl-metric"><?= count($directory) ?></div></div>
</div>
<section class="bl-card" aria-labelledby="directory-title">
    <div class="bl-teacher-section-head">
        <div><h2 id="directory-title">Student directory</h2><p class="bl-muted">Only enrollments in courses you own are shown.</p></div>
        <?php if($directory): ?><div class="bl-field bl-teacher-search"><label for="student-search">Find a student or course</label><input type="search" id="student-search" placeholder="Search directory" autocomplete="off" data-bl-directory-search></div><?php endif; ?>
    </div>
    <?php if(!$directory): ?>
        <div class="bl-teacher-empty"><h3>No enrolled students yet</h3><p class="bl-muted">Students will appear here after enrolling in your courses.</p><a class="bl-button bl-button-secondary" href="teacher_courses.php">View courses</a></div>
    <?php else: ?>
        <div class="bl-teacher-directory" id="student-directory">
            <div class="bl-teacher-directory-head" aria-hidden="true"><span>Student</span><span>Course</span><span>Action</span></div>
            <?php foreach($directory as $entry): ?>
                <article class="bl-teacher-directory-row" data-bl-directory-row>
                    <div class="bl-teacher-student"><span class="bl-teacher-initial" aria-hidden="true"><?= bl_backend_e((preg_match('/^./u',$entry['username'],$initial) ? $initial[0] : '?')) ?></span><strong><?= bl_backend_e($entry['username']) ?></strong></div>
                    <div><span class="bl-teacher-mobile-label">Course</span><?= bl_backend_e($entry['course_name']) ?></div>
                    <a class="bl-button bl-button-secondary" href="grading_system.php?chosen_id=<?= (int)$entry['id'] ?>&amp;chosen_course=<?= (int)$entry['course_id'] ?>">View grades</a>
                </article>
            <?php endforeach; ?>
        </div>
        <p class="bl-muted bl-teacher-count" id="student-count" role="status"><?= count($directory) ?> enrollment(s)</p>
    <?php endif; ?>
</section>
<?php bl_teacher_page_end(); ?>
