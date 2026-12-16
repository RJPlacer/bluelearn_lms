<?php
require __DIR__.'/TeacherPage.php';
bl_teacher_page_start('edit_task.php',$me['username'],'Edit task',$owned['course_name']);
$e = 'bl_visual_escape';
?>
<p><a href="teacher_content.php?course_id=<?= $course ?>">Back to content</a></p>
<?php bl_course_notice_html(); ?>
<?php if ($owned['archived_at']!==null): ?><p>Archived course. Task editing is closed.</p><?php else: ?>
<form method="post" class="bl-card bl-teacher-stack" action="tasks.php" enctype="multipart/form-data" id="rubric-form" <?= !$items?'data-optional-criteria':'' ?>>
<?php bl_teacher_csrf(); ?><input type="hidden" name="course_id" value="<?= $course ?>"><input type="hidden" name="task_id" value="<?= $id ?>">
<div class="bl-field"><label for="task-title">Task name</label><input id="task-title" name="task_name" required maxlength="255" value="<?= $e($task['task_name']) ?>"></div>
<div class="bl-field"><label for="task-description">Instructions</label><textarea id="task-description" name="task_description" rows="5"><?= $e($task['description']) ?></textarea></div>
<div class="bl-field"><label for="task-deadline">Deadline (optional)</label><input type="datetime-local" id="task-deadline" name="task_deadline" step="1" value="<?= $e(str_replace(' ','T',$task['task_deadline']??'')) ?>"></div>
<div class="bl-field"><label for="task-duration">Estimated minutes (optional)</label><input type="number" id="task-duration" name="duration_minutes" min="1" max="1440" value="<?= $e($task['duration_minutes']) ?>"></div>
<div class="bl-field"><label for="task-points">Points possible</label><input type="number" id="task-points" name="overall_score" min="1" max="100" required value="<?= (int)$task['total_score'] ?>" <?= $locked?'readonly':'' ?>></div>
<div class="bl-field"><label for="task-file">Replace attachment (optional)</label><input type="file" id="task-file" name="task_file"></div>
<h2>Grading criteria</h2>
<?php if ($locked): ?><p>Criteria are read-only because this task has academic records.</p>
<ul><?php foreach ($items as $item): ?><li><?= $e($item['criteria_name'].' · '.$item['weight_percentage'].'%') ?></li><?php endforeach; ?></ul>
<?php else: ?>
<div id="rubric_rows"><?php foreach ($items as $item): ?><div class="bl-rubric-row bl-teacher-criteria">
    <div class="bl-field"><label>Criterion<input name="criteria_name[]" maxlength="100" required value="<?= $e($item['criteria_name']) ?>"></label></div>
    <div class="bl-field"><label>Weight (%)<input name="weight_percentage[]" type="number" min="1" max="100" required value="<?= $e((int)$item['weight_percentage']) ?>"></label></div>
    <button type="button" class="bl-button bl-button-secondary" data-remove>Remove</button>
</div><?php endforeach; ?></div>
<p id="rubric-total" role="status">Criteria weights must total 100%.</p>
<button type="button" class="bl-button bl-button-secondary" id="add_rubric">Add criterion</button>
<template id="rubric-template"><div class="bl-rubric-row bl-teacher-criteria">
    <div class="bl-field"><label>Criterion<input name="criteria_name[]" maxlength="100" required></label></div>
    <div class="bl-field"><label>Weight (%)<input name="weight_percentage[]" type="number" min="1" max="100" required></label></div>
    <button type="button" class="bl-button bl-button-secondary" data-remove>Remove</button>
</div></template>
<script src="../js/assessment.js" defer></script>
<?php endif; ?>
<div><button class="bl-button" name="update_task" value="1">Save task</button></div>
</form><?php endif; ?>
<?php bl_teacher_page_end(); ?>
