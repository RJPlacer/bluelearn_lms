<?php
if (($me['role'] ?? null) !== 'student' || !isset($course, $lessons, $tasks, $progress)) {
    http_response_code(403);
    exit('Forbidden');
}
require_once __DIR__.'/PortalChrome.php';

$e = 'bl_visual_escape';
$token = $e(bl_auth_csrf());
$archived = $course['archived_at'] !== null;
$total = (int) $progress['total'];
$submitted = (int) $progress['submitted'];
$percent = $total > 0 ? round(100 * $submitted / $total, 2) : 0;
$route = 'student_tasks.php';
$dateLabel = static function (?string $value): string {
    $timestamp = $value === null ? false : strtotime($value);
    return $timestamp === false ? '—' : date('M j, Y, g:i A', $timestamp);
};
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $e($course['course_name']) ?> | BlueLearn</title>
    <link rel="stylesheet" href="../css/bluelearn-ui.css">
    <link rel="stylesheet" href="../css/portal-overview.css">
    <link rel="stylesheet" href="../css/visual-system.css">
    <link rel="stylesheet" href="../css/student-tasks.css">
    <script src="../js/visual-system.js" defer></script>
</head>
<body class="bl-ui bl-portal">
<a class="bl-skip" href="#main">Skip to content</a>
<div class="bl-portal-layout">
    <?php bl_visual_sidebar('student', $route); ?>
    <div class="bl-portal-main">
        <?php bl_visual_topbar('student', $route, $me['username']); ?>
        <main id="main" class="bl-portal-content bl-student-tasks" tabindex="-1">
            <header class="bl-portal-intro">
                <div>
                    <p><a href="student_enrolled_courses.php">&larr; My courses</a></p>
                    <h1><?= $e($course['course_name']) ?></h1>
                </div>
            </header>

            <?php if (($_GET['bl_live']??null)!=='1') bl_course_notice_html(); ?>
            <p role="status" id="submission-save-status"></p>
            <?php if ($archived): ?>
                <p class="bl-notice">This course is archived. You can view materials and results. Submissions are closed.</p>
            <?php endif; ?>

            <section class="bl-card bl-task-progress" id="task-progress" data-bl-live aria-labelledby="progress-heading">
                <h2 id="progress-heading">Task progress</h2>
                <?php if ($total): ?>
                    <div class="bl-portal-section-head">
                        <p><strong><?= $submitted ?> of <?= $total ?></strong> tasks submitted</p>
                        <p class="bl-muted"><?= $percent ?>%</p>
                    </div>
                    <progress value="<?= $percent ?>" max="100" aria-label="Percentage of tasks submitted"><?= $percent ?>%</progress>
                <?php else: ?>
                    <p class="bl-muted">Progress will appear once your teacher publishes a task.</p>
                <?php endif; ?>
            </section>

            <?php if (!empty($course['objectives']) || !empty($course['learning_outcomes'])): ?>
                <div class="bl-grid">
                    <?php foreach (['objectives' => 'Course objectives', 'learning_outcomes' => 'Learning outcomes'] as $field => $label): ?>
                        <?php if (!empty($course[$field])): ?>
                            <section class="bl-card">
                                <h2><?= $label ?></h2>
                                <p class="bl-course-text"><?= $e($course[$field]) ?></p>
                            </section>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <section class="bl-portal-section" aria-labelledby="lessons-heading">
                <h2 id="lessons-heading">Lessons</h2>
                <?php if (!$lessons): ?>
                    <p class="bl-card bl-muted">No lessons have been published yet.</p>
                <?php else: ?>
                    <div class="bl-grid">
                        <?php foreach ($lessons as $lesson): ?>
                            <article class="bl-card bl-course-lesson" id="lesson-<?= (int)$lesson['id'] ?>">
                                <h3><?= $e($lesson['title']) ?></h3>
                                <p class="bl-course-text"><?= $e($lesson['description']) ?></p>
                                <p class="bl-muted bl-course-date">
                                    Added <?= $e($dateLabel($lesson['created_at'])) ?><br>
                                    <?= $lesson['deadline'] ? 'Due '.$e($dateLabel($lesson['deadline'])) : 'No deadline' ?>
                                    <?php if ($lesson['duration_minutes']): ?><br>About <?= (int)$lesson['duration_minutes'] ?> minutes<?php endif; ?>
                                </p>
                                <?php if (!empty($lesson['file_path'])): ?>
                                    <a class="bl-button bl-button-secondary" href="download_attachment.php?kind=lesson&amp;id=<?= (int) $lesson['id'] ?>">
                                        <?= bl_visual_icon('file-text') ?> Download attachment
                                    </a>
                                <?php else: ?>
                                    <p class="bl-muted bl-course-date">No attachment</p>
                                <?php endif; ?>
                                <?php if ($lesson['linked_task']): ?><p><a href="#task-<?= (int)$lesson['linked_task'] ?>">Graded task: <?= $e($lesson['task_name']) ?></a></p><?php endif; ?>
                                <?php if (!$archived): ?>
                                    <form method="post" action="student_progress.php?course_id=<?= $course_id ?>">
                                        <input type="hidden" name="csrf_token" value="<?= $token ?>"><input type="hidden" name="lesson_id" value="<?= (int)$lesson['id'] ?>">
                                        <input type="hidden" name="return_to_course" value="1">
                                        <button class="bl-button bl-button-secondary" name="completion_action" value="<?= $lesson['completed_at']?'undo':'complete' ?>"><?= $lesson['completed_at']?'Undo completion':'Mark lesson complete' ?></button>
                                    </form>
                                <?php endif; ?>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>

            <section class="bl-portal-section" aria-labelledby="tasks-heading">
                <h2 id="tasks-heading">Tasks</h2>
                <div class="bl-actions"><span id="tasks-updated" data-bl-live>Last updated <?= $e($now) ?></span>
                <button type="button" class="bl-button bl-button-secondary" data-bl-refresh>Refresh now</button></div>
                <?php if (!$tasks): ?>
                    <p class="bl-card bl-muted">No tasks have been published yet.</p>
                <?php else: ?>
                    <div class="bl-course-task-list">
                        <?php $taskAnchors = []; foreach ($tasks as $task): ?>
                            <?php
                            $taskId = (int) $task['task_id'];
                            $hasSubmission = $task['submission_id'] !== null;
                            $deadline = $task['task_deadline'];
                            $status = match (true) {
                                $hasSubmission => 'Submitted',
                                $archived => 'Closed',
                                (bool) $task['deadline_passed'] => 'Deadline passed',
                                default => 'Open',
                            };
                            $statusClass = match ($status) {
                                'Submitted' => '',
                                'Open' => ' bl-task-open',
                                default => ' bl-badge-warn',
                            };
                            $anchor = 'task-'.$taskId.(isset($taskAnchors[$taskId])?'-'.$task['submission_id']:'');
                            $taskAnchors[$taskId] = true;
                            $inputId = 'submission-'.$taskId.'-'.(int) $task['submission_id'];
                            ?>
                            <article class="bl-card" id="<?= $e($anchor) ?>">
                                <div class="bl-portal-section-head bl-task-title">
                                    <h3 tabindex="-1"><?= $e($task['task_name']) ?></h3>
                                    <span class="bl-badge<?= $statusClass ?>"><?= $status ?></span>
                                </div>
                                <p class="bl-course-text"><?= $e($task['description']) ?></p>
                                <div class="bl-actions bl-muted bl-course-date" id="task-score-<?= $taskId ?>-<?= (int)$task['submission_id'] ?>" data-bl-live>
                                    <span>Added <?= $e($dateLabel($task['created_at'])) ?></span>
                                    <span><?= $deadline ? 'Due '.$e($dateLabel($deadline)) : 'No deadline' ?></span>
                                    <?php if ($task['duration_minutes']): ?><span>About <?= (int)$task['duration_minutes'] ?> minutes</span><?php endif; ?>
                                    <?php if ($hasSubmission): ?><a href="student_view_score.php?submission_id=<?= (int)$task['submission_id'] ?>">Receipt and feedback</a><?php endif; ?>
                                    <?php if ($task['grade'] !== null): ?>
                                        <span>Score <strong><?= (int) $task['grade'] ?></strong></span>
                                    <?php elseif ($hasSubmission): ?>
                                        <span>Not graded yet</span>
                                    <?php endif; ?>
                                </div>
                                <?php if (!empty($task['task_attachment']) || $hasSubmission): ?>
                                    <div class="bl-actions bl-task-downloads">
                                        <?php if (!empty($task['task_attachment'])): ?>
                                            <a class="bl-button bl-button-secondary" href="download_attachment.php?kind=task&amp;id=<?= $taskId ?>">
                                                <?= bl_visual_icon('file-text') ?> Download instructions
                                            </a>
                                        <?php endif; ?>
                                        <?php if ($hasSubmission): ?>
                                            <a class="bl-button bl-button-secondary" href="download_attachment.php?kind=submission&amp;id=<?= (int) $task['submission_id'] ?>">
                                                <?= bl_visual_icon('file-text') ?> Download your submission
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>
                                <?php if ($status === 'Open'): ?>
                                    <form method="post" action="<?= $route ?>?course_id=<?= $course_id ?>" enctype="multipart/form-data" class="bl-task-submit" data-bl-submission-save>
                                        <input type="hidden" name="csrf_token" value="<?= $token ?>">
                                        <input type="hidden" name="course_id" value="<?= $course_id ?>">
                                        <input type="hidden" name="task_id" value="<?= $taskId ?>">
                                        <div class="bl-field">
                                            <label for="<?= $inputId ?>">Submission file</label>
                                            <input type="file" id="<?= $inputId ?>" name="submission_file" accept=".pdf,.docx,.pptx,.xlsx,.jpg,.jpeg,.png,.txt" aria-describedby="<?= $inputId ?>-help" required>
                                            <small class="bl-muted" id="<?= $inputId ?>-help">PDF, DOCX, PPTX, XLSX, JPG, PNG or TXT, up to 20 MB.</small>
                                        </div>
                                        <button class="bl-button" type="submit" name="submit_task" value="1"><?= bl_visual_icon('upload') ?> Submit file</button>
                                    </form>
                                <?php endif; ?>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>
        </main>
    </div>
</div>
</body>
</html>
