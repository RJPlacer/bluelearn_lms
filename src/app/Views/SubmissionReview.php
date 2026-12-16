<?php
require_once __DIR__.'/TeacherPage.php';
bl_teacher_page_start('review_submissions.php',$me['username'],'Review submissions','Grade submissions across your courses.');
$e = 'bl_visual_escape';
?>
<div id="review-save-status" role="status"><?php if (($_GET['bl_live']??null)!=='1') bl_course_notice_html(); ?></div>
<div class="bl-actions" aria-label="Queue refresh">
    <span id="review-updated" data-bl-live>Last updated <?= $e($now) ?></span>
    <button class="bl-button bl-button-secondary" type="button" data-bl-refresh>Refresh now</button>
    <button class="bl-button bl-button-secondary" type="button" data-bl-refresh="review-queue" hidden>New submissions or queue changes</button>
</div>
<div id="review-workspace"><div class="bl-review-layout<?= $detail?' bl-review-open':'' ?>" <?= $detail?'data-bl-review-open':'' ?>>
    <div class="bl-review-list">
        <form method="get" class="bl-card bl-review-filters">
            <?php if ($filters['student_id']): ?><input type="hidden" name="student_id" value="<?= $filters['student_id'] ?>"><?php endif; ?>
            <label>Course <select name="course_id"><option value="0">All courses</option>
                <?php foreach ($courses as $course): ?><option value="<?= (int)$course['id'] ?>" <?= (int)$course['id']===$filters['course_id']?'selected':'' ?>><?= $e($course['course_name']) ?></option><?php endforeach; ?>
            </select></label>
            <label>Task <select name="task_id"><option value="0">All tasks</option>
                <?php foreach ($tasks as $task): ?><option value="<?= (int)$task['id'] ?>" <?= (int)$task['id']===$filters['task_id']?'selected':'' ?>><?= $e($task['course_name'].' · '.$task['task_name']) ?></option><?php endforeach; ?>
            </select></label>
            <label>Student search <input name="q" maxlength="100" value="<?= $e($filters['q']) ?>"></label>
            <label>Status <select name="status">
                <?php foreach ($statuses as $value=>$label): ?><option value="<?= $e($value) ?>" <?= $value===$filters['status']?'selected':'' ?>><?= $e($label) ?></option><?php endforeach; ?>
            </select></label>
            <div class="bl-actions"><button class="bl-button">Apply filters</button><a href="review_submissions.php">Clear filters</a></div>
        </form>
        <div id="review-queue" data-bl-live data-bl-live-defer class="bl-teacher-stack">
            <p><strong><?= $pending ?></strong> pending across your active courses</p>
            <?php if (!$rows): ?><p>No submissions match these filters.</p><?php endif; ?>
            <?php foreach (array_slice($rows,0,40) as $row): ?>
                <article class="bl-card" data-submission-id="<?= (int)$row['id'] ?>">
                    <a href="<?= $e($url(['submission_id'=>$row['id']])) ?>" <?= (int)$row['id']===$selected?'aria-current="true"':'' ?>><strong><?= $e($row['student_name']) ?></strong> · <?= $e($row['task_name']) ?></a>
                    <p><?= $e($row['course_name']) ?> · <?= $e($row['submitted_at']) ?></p>
                    <p><?= $row['grade']===null?'Awaiting score':$e($row['grade'].' / '.$row['total_score']) ?>
                    <?php if ($row['copies']>1): ?><span class="bl-badge bl-badge-warn">Duplicate submissions</span><?php endif; ?></p>
                </article>
            <?php endforeach; ?>
            <nav class="bl-actions" aria-label="Queue pages">
                <?php if ($filters['page']>1): ?><a href="<?= $e($url(['page'=>$filters['page']-1,'submission_id'=>$selected])) ?>">Previous</a><?php endif; ?>
                <?php if (count($rows)>40): ?><a href="<?= $e($url(['page'=>$filters['page']+1,'submission_id'=>$selected])) ?>">Next page</a><?php endif; ?>
            </nav>
            <?php if ($filters['task_id']): ?>
            <section class="bl-card"><h2>Task roster</h2>
                <?php $counts = array_count_values(array_column($roster,'status')); ?>
                <p>Submitted <?= ($counts['Submitted']??0)+($counts['Graded']??0) ?> · Graded <?= $counts['Graded']??0 ?> · Not submitted <?= $counts['Not submitted']??0 ?> · Missing <?= $counts['Missing']??0 ?></p>
                <ul><?php foreach ($roster as $entry): ?><li><?= $e($entry['student_name']) ?> · <?= $e($entry['status']) ?>
                    <?php if ($entry['copies']>1): ?> · Duplicate submissions<?php endif; ?>
                    <?php if ($entry['submission_id']): ?><a href="<?= $e($url(['submission_id'=>$entry['submission_id']])) ?>">Open submission</a><?php endif; ?>
                </li><?php endforeach; ?></ul>
            </section>
            <?php endif; ?>
        </div>
    </div>
    <?php if ($detail): ?>
        <section class="bl-card bl-review-detail" aria-labelledby="review-detail-heading">
            <a href="<?= $e($url()) ?>">Back to queue</a>
            <h2 id="review-detail-heading" tabindex="-1"><?= $e($detail['task_name']) ?></h2>
            <p><?= $e($detail['student_name'].' · '.$detail['course_name'].' · '.$detail['submitted_at']) ?></p>
            <div class="bl-actions">
                <?php if ($detail['file_path']): ?><a class="bl-button bl-button-secondary" href="download_attachment.php?kind=submission&amp;id=<?= $selected ?>">Download submission</a><?php endif; ?>
                <?php if ($detail['instructions_file']): ?><a href="download_attachment.php?kind=task&amp;id=<?= (int)$detail['task_id'] ?>">Download task instructions</a><?php endif; ?>
            </div>
            <h3>Task instructions</h3><p class="bl-review-text"><?= $e($detail['description']) ?></p>
            <?php if ($criteria): ?><h3>Grading criteria</h3><ul><?php foreach ($criteria as $criterion): ?><li><?= $e($criterion['criteria_name'].' · '.$criterion['weight_percentage'].'%') ?></li><?php endforeach; ?></ul><?php endif; ?>
            <?php if ($error): ?><p role="alert"><?= $e($error) ?> <a href="<?= $e($url(['submission_id'=>$selected])) ?>">Reload saved review</a></p><?php endif; ?>
            <?php if ($detail['copies']>1): ?><p role="status">Duplicate records need review before a score can be saved.</p>
                <a href="<?= $e($url(['status'=>'duplicates','task_id'=>$detail['task_id'],'student_id'=>$detail['user_id'],'page'=>1])) ?>">View duplicate records</a>
            <?php elseif ($detail['archived_at']!==null || !$detail['published']): ?><p>Grading is closed for this archived course or draft task.</p>
            <?php else: ?>
                <form method="post" action="<?= $e($url(['submission_id'=>$selected])) ?>" class="bl-teacher-stack" data-bl-review-save>
                    <?php bl_teacher_csrf(); ?>
                    <input type="hidden" name="version" value="<?= $e($error && is_string($_POST['version']??null)?$_POST['version']:$detail['version']) ?>">
                    <div class="bl-field"><label for="review-score">Score out of <?= (int)$detail['total_score'] ?></label>
                        <input type="number" min="0" max="<?= (int)$detail['total_score'] ?>" id="review-score" name="grade" value="<?= $e(is_string($_POST['grade']??null)?$_POST['grade']:$detail['grade']) ?>"></div>
                    <div class="bl-field"><label for="review-feedback">Feedback (optional)</label><textarea id="review-feedback" name="feedback_text" rows="5" maxlength="4000"><?= $e(is_string($_POST['feedback_text']??null)?$_POST['feedback_text']:'') ?></textarea></div>
                    <div class="bl-actions"><button class="bl-button">Save</button><button class="bl-button bl-button-secondary" name="save_next" value="1">Save &amp; next</button></div>
                </form>
            <?php endif; ?>
            <h3>Feedback history</h3>
            <?php if (!$history): ?><p>No feedback published yet.</p><?php endif; ?>
            <?php foreach ($history as $entry): ?><article><time><?= $e($entry['created_at']) ?></time><p class="bl-review-text"><?= $e($entry['feedback_text']) ?></p></article><?php endforeach; ?>
        </section>
    <?php endif; ?>
</div>
</div><?php bl_teacher_page_end(); ?>

