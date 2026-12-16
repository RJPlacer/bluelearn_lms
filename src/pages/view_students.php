<?php
require_once __DIR__.'/backend_security.php';
bl_auth_session();
require __DIR__.'/connection.php';
$me=bl_session_guard($conn,'teacher');
$search = $_GET['q'] ?? '';
$search = is_string($search) && mb_check_encoding($search, 'UTF-8') ? mb_substr(trim($search), 0, 150, 'UTF-8') : '';
$requestedPage = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 1;
$directory = bl_backend_directory_page($conn, (int) $me['id'], $search, $requestedPage);
$stats = $directory['stats'];
$rows = $directory['rows'];
$pageUrl = static fn(int $page): string => 'view_students.php?'.http_build_query([
    'q' => $search === '' ? null : $search,
    'page' => $page,
]).'#directory-title';
require dirname(__DIR__).'/app/Views/TeacherPage.php';
bl_teacher_page_start('view_students.php',$me['username'],'Students','View students enrolled in your courses and access their grades.');
?>
<div class="bl-teacher-metrics">
    <div class="bl-card"><span class="bl-muted">Students</span><div class="bl-metric"><?= (int) $stats['students'] ?></div></div>
    <div class="bl-card"><span class="bl-muted">Courses represented</span><div class="bl-metric"><?= (int) $stats['courses'] ?></div></div>
    <div class="bl-card"><span class="bl-muted">Enrollments</span><div class="bl-metric"><?= (int) $stats['enrollments'] ?></div></div>
</div>
<section class="bl-card" aria-labelledby="directory-title">
    <div class="bl-teacher-section-head">
        <div><h2 id="directory-title">Student directory</h2><p class="bl-muted">Only enrollments in courses you own are shown.</p></div>
    </div>
    <?php if ((int) $stats['enrollments'] > 0 || $search !== ''): ?>
        <form class="bl-teacher-search" method="get" action="view_students.php#directory-title">
            <div class="bl-field">
                <label for="student-search">Find a student or course</label>
                <input type="search" id="student-search" name="q" maxlength="150" autocomplete="off" value="<?= bl_backend_e($search) ?>">
            </div>
            <button class="bl-button" type="submit"><?= bl_visual_icon('search') ?> Search</button>
            <?php if ($search !== ''): ?><a class="bl-button bl-button-secondary" href="view_students.php#directory-title">Clear search</a><?php endif; ?>
        </form>
    <?php endif; ?>
    <?php if (!$rows && $search !== ''): ?>
        <div class="bl-teacher-empty"><h3>No matching enrollments</h3><p class="bl-muted">Try another student username or course name.</p></div>
    <?php elseif (!$rows): ?>
        <div class="bl-teacher-empty"><h3>No enrolled students yet</h3><p class="bl-muted">Students will appear here after enrolling in your courses.</p><a class="bl-button bl-button-secondary" href="teacher_courses.php">View courses</a></div>
    <?php else: ?>
        <div class="bl-teacher-directory" id="student-directory">
            <div class="bl-teacher-directory-head" aria-hidden="true"><span>Student</span><span>Course</span><span>Action</span></div>
            <?php foreach($rows as $entry): ?>
                <article class="bl-teacher-directory-row" data-bl-directory-row>
                    <div class="bl-teacher-student"><span class="bl-teacher-initial" aria-hidden="true"><?= bl_backend_e((preg_match('/^./u',$entry['username'],$initial) ? $initial[0] : '?')) ?></span><strong><?= bl_backend_e($entry['username']) ?></strong></div>
                    <div><span class="bl-teacher-mobile-label">Course</span><?= bl_backend_e($entry['course_name']) ?></div>
                    <a class="bl-button bl-button-secondary" href="review_submissions.php?status=all&amp;student_id=<?= (int)$entry['id'] ?>&amp;course_id=<?= (int)$entry['course_id'] ?>">View submissions</a>
                    <a class="bl-button bl-button-secondary" href="grading_system.php?chosen_id=<?= (int)$entry['id'] ?>&amp;chosen_course=<?= (int)$entry['course_id'] ?>">View grades</a>
                </article>
            <?php endforeach; ?>
        </div>
        <p class="bl-muted bl-teacher-count">Showing <?= $directory['offset'] + 1 ?> to <?= $directory['offset'] + count($rows) ?> of <?= $directory['matches'] ?> enrollments</p>
        <?php bl_teacher_pagination($directory['page'], $directory['totalPages'], $pageUrl, 'Student directory pages'); ?>
    <?php endif; ?>
</section>
<?php bl_teacher_page_end(); ?>
