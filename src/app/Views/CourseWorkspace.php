<?php
// B4: controller-owned data only; this view is not an endpoint.
if (!isset($b4Mode,$teacher_id) && !isset($b4Mode,$teacher)) {http_response_code(403);exit('Forbidden');}
if (!in_array($b4Mode,['courses','lesson'],true) || !function_exists('bl_auth_csrf')) {http_response_code(403);exit('Forbidden');}
$e=static fn($v): string => htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
$editing=$b4Mode==='lesson';
$title=$editing?'Edit lesson':'Manage courses';
$token=$e(bl_auth_csrf());
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?= $e($title) ?> | BlueLearn</title><link rel="stylesheet" href="../css/bluelearn-ui.css"><link rel="stylesheet" href="../css/portal-overview.css"><link rel="stylesheet" href="../css/course-workspace.css"><link rel="stylesheet" href="../css/visual-system.css"><script src="../js/visual-system.js" defer></script></head>
<body class="bl-ui bl-portal bl-workspace"><a class="bl-skip" href="#main">Skip to content</a><div class="bl-portal-layout"><?php require_once __DIR__.'/PortalChrome.php'; bl_visual_sidebar('teacher','teacher_courses.php'); ?><div class="bl-portal-main"><?php bl_visual_topbar('teacher','teacher_courses.php',(string)($me['username']??'Account')); ?><main id="main" tabindex="-1" class="bl-portal-content">
<p class="bl-eyebrow bl-muted">Teaching workspace</p><h1><?= $e($title) ?></h1>
<?php bl_course_notice_html(); ?>
<?php if($editing): ?>
<p><a href="teacher_content.php?course_id=<?= (int)$course_id ?>">&larr; Back to course workspace</a></p><section class="bl-card"><h2><?= $e($lesson['title']) ?></h2><p class="bl-muted">Update lesson details or replace its attachment. Leave the file field empty to retain the existing file.</p><form method="post" enctype="multipart/form-data" action="edit_lesson.php?lesson_id=<?= (int)$lesson['id'] ?>"><input type="hidden" name="csrf_token" value="<?= $token ?>"><input type="hidden" name="lesson_id" value="<?= (int)$lesson['id'] ?>"><div class="bl-field"><label for="lesson-title">Title</label><input id="lesson-title" name="title" required maxlength="255" value="<?= $e($lesson['title']) ?>"></div><div class="bl-field"><label for="lesson-description">Description</label><textarea id="lesson-description" name="description" required rows="6"><?= $e($lesson['description']) ?></textarea></div><div class="bl-field"><label for="lesson-deadline">Deadline (optional)</label><input id="lesson-deadline" type="datetime-local" name="deadline" step="1" value="<?= $e(str_replace(' ','T',$lesson['deadline']??'')) ?>"></div><div class="bl-field"><label for="lesson-duration">Estimated minutes (optional)</label><input type="number" id="lesson-duration" name="duration_minutes" min="1" max="1440" value="<?= $e($lesson['duration_minutes']) ?>"></div><div class="bl-field"><label for="linked-task">Graded task (optional)</label><select id="linked-task" name="linked_task"><option value="">No linked task</option><?php foreach ($lessonTasks as $task): ?><option value="<?= (int)$task['id'] ?>" <?= (int)$task['id']===(int)$linkedTask?'selected':'' ?>><?= $e($task['task_name'].($task['published']?'':' (draft)')) ?></option><?php endforeach; ?></select></div><div class="bl-field"><label for="lesson-file">Replacement attachment (optional)</label><input id="lesson-file" type="file" name="lesson_file" accept=".pdf,.docx,.pptx"><small>PDF, DOCX or PPTX; maximum 20 MB.</small><?php if(!empty($lesson['file_path'])): ?><a href="download_attachment.php?kind=lesson&amp;id=<?= (int)$lesson['id'] ?>">Download existing attachment</a><?php endif; ?></div><div class="bl-actions"><button class="bl-button" type="submit" name="edit_lesson" value="1">Save lesson</button><a class="bl-button bl-button-secondary" href="teacher_content.php?course_id=<?= (int)$course_id ?>">Cancel</a></div></form></section>
<?php else: ?>
<details class="bl-management-create"<?= !$total_courses ? ' open' : '' ?>>
    <summary class="bl-button"><?= bl_visual_icon('plus') ?> New course</summary>
    <form method="post" action="teacher_courses.php">
        <input type="hidden" name="csrf_token" value="<?= $token ?>">
        <div class="bl-field"><label for="new-course-name">Course name</label><input name="course_name" id="new-course-name" required maxlength="100"></div>
        <div class="bl-field"><label for="new-course-description">Description</label><textarea id="new-course-description" name="course_description" rows="3" maxlength="255" required></textarea></div>
        <button class="bl-button" type="submit" name="add_course" value="1">Create course</button>
    </form>
</details>
<section class="bl-management-section" aria-labelledby="course-list">
    <div class="bl-portal-section-head">
        <div><h2 id="course-list">Your courses</h2><p class="bl-muted"><?= (int)$total_courses ?> courses</p></div>
    </div>
    <details class="bl-card" id="course-list-preferences" <?= ($_GET['preferences']??null)==='1'?'open':'' ?>>
        <summary><?= bl_visual_icon('list-filter') ?> Course list preferences</summary>
        <form class="bl-actions" method="post" action="teacher_courses.php">
            <input type="hidden" name="csrf_token" value="<?= $token ?>">
            <label>Courses per page <input type="number" name="records_per_page" min="1" max="100" value="<?= $records_per_page ?>" required></label>
            <label>Course order <select name="sort_order">
                <option value="ASC" <?= $sort_order==='ASC'?'selected':'' ?>>Ascending</option>
                <option value="DESC" <?= $sort_order==='DESC'?'selected':'' ?>>Descending</option>
            </select></label>
            <button class="bl-button bl-button-secondary" name="save_preferences" value="1">Save preferences</button>
        </form>
    </details>
    <form method="get" class="bl-card bl-actions">
        <label>Search courses <input name="q" maxlength="100" value="<?= $e($search) ?>"></label>
        <label>Availability <select name="catalog"><?php foreach (['all'=>'All courses','active'=>'Active','archived'=>'Archived'] as $value=>$label): ?>
            <option value="<?= $value ?>" <?= $value===$catalog?'selected':'' ?>><?= $label ?></option>
        <?php endforeach; ?></select></label>
        <button class="bl-button bl-button-secondary">Apply filters</button>
    </form>
    <?php if(!$courses): ?><p class="bl-card">No courses match these filters.</p><?php endif; ?>
    <?php foreach($courses as $course): $cid=(int)$course['id']; ?>
    <article class="bl-card bl-management-record">
        <div class="bl-management-record-main">
            <div>
                <h3><?= $e($course['course_name']) ?></h3>
                <?php if(!empty($course['archived_at'])): ?><span class="bl-badge bl-badge-warn">Archived</span><?php endif; ?>
                <?php if($course['course_description']!==''): ?><p class="bl-muted bl-b4-description"><?= $e($course['course_description']) ?></p><?php endif; ?>
                <p class="bl-management-code">Enrollment code <strong><?= $e($course['course_code']) ?></strong></p>
            </div>
            <a class="bl-button" href="teacher_content.php?course_id=<?= $cid ?>">Open content</a>
        </div>
        <details class="bl-management-options">
            <summary class="bl-button bl-button-secondary" aria-label="Actions for <?= $e($course['course_name']) ?>">Actions <?= bl_visual_icon('chevron-down') ?></summary>
            <div class="bl-management-panel">
                <details class="bl-management-subform">
                    <summary class="bl-management-danger"><?= bl_visual_icon('trash-2') ?> Delete empty course</summary>
                    <p class="bl-muted">Only courses without academic records can be deleted.</p>
                    <form method="post" action="teacher_courses.php">
                        <input type="hidden" name="csrf_token" value="<?= $token ?>">
                        <input type="hidden" name="id" value="<?= $cid ?>">
                        <button class="bl-button bl-danger-button" name="delete_course" value="1" type="submit">Confirm deletion</button>
                    </form>
                </details>
            </div>
        </details>
    </article>
    <?php endforeach; ?>
    <?php if($total_pages>1): ?><nav class="bl-actions bl-portal-pagination" aria-label="Course pages"><?php if($current_page>1): ?><a class="bl-button bl-button-secondary" href="?<?= $e(http_build_query(['page'=>$current_page-1,'q'=>$search,'catalog'=>$catalog])) ?>">Previous</a><?php endif; ?><span>Page <?= (int)$current_page ?> of <?= (int)$total_pages ?></span><?php if($current_page<$total_pages): ?><a class="bl-button bl-button-secondary" href="?<?= $e(http_build_query(['page'=>$current_page+1,'q'=>$search,'catalog'=>$catalog])) ?>">Next</a><?php endif; ?></nav><?php endif; ?>
</section>
<?php endif; ?></main></div></div></body></html>
