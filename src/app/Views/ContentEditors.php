<div class="bl-teacher-stack" style="margin-top:1rem">
    <section class="bl-card" aria-labelledby="lessons-heading">
        <h2 id="lessons-heading">Lessons</h2>
        <details class="bl-management-create" id="add-lesson">
            <summary class="bl-button"><?= bl_visual_icon('plus') ?> New lesson</summary>
        <form method="post" enctype="multipart/form-data" action="manage_lessons.php">
            <input type="hidden" name="request_key" value="<?= bin2hex(random_bytes(16)) ?>">
            <?php bl_teacher_csrf(); ?><input type="hidden" name="course_id" value="<?= (int)$course_id ?>">
            <div class="bl-teacher-field-grid">
                <div class="bl-field"><label for="lesson_title">Lesson title</label><input name="lesson_title" id="lesson_title" required maxlength="255"></div>
                <div class="bl-field"><label for="lesson_deadline">Deadline (optional)</label><input type="datetime-local" name="lesson_deadline" id="lesson_deadline"></div>
                <div class="bl-field"><label for="lesson-duration">Estimated minutes (optional)</label><input type="number" id="lesson-duration" name="duration_minutes" min="1" max="1440"></div>
                <div class="bl-field bl-teacher-field-wide"><label for="lesson_description">Description</label><textarea name="lesson_description" id="lesson_description" rows="4" required></textarea></div>
                <div class="bl-field"><label for="lesson_file">Attachment (optional)</label><input type="file" name="lesson_file" id="lesson_file"></div>
                <div class="bl-field"><label for="lesson_published">Publication</label><select name="published" id="lesson_published"><option value="0">Draft</option><option value="1">Published</option></select></div>
            </div><div class="bl-teacher-form-actions"><button type="submit" name="add_lesson" id="add_lesson" class="bl-button">Add lesson</button></div>
        </form>
        </details>
        <?php if(!$lessons_result->num_rows): ?><p class="bl-muted">No lessons in this course yet.</p><?php else: ?>
        <form method="post" action="manage_lessons.php" data-bl-select-rows>
            <?php bl_teacher_csrf(); ?><input type="hidden" name="course_id" value="<?= (int)$course_id ?>">
            <div class="bl-table-wrap bl-teacher-table bl-management-table" role="region" aria-label="Lessons" tabindex="0">
            <table id="lesson_table"><thead><tr><th scope="col">Select</th><th scope="col">Lesson</th><th scope="col">Deadline</th><th scope="col">Actions</th></tr></thead><tbody>
            <?php while($lesson=$lessons_result->fetch_assoc()): $id=(int)$lesson['id']; ?><tr>
                <td><input type="checkbox" name="ids[]" value="<?= $id ?>" aria-label="Select <?= $e($lesson['title']) ?>"></td>
                <td><strong><?= $e($lesson['title']) ?></strong></td>
                <td><?= $e($lesson['deadline']??'No deadline') ?></td>
                <td>
                    <details class="bl-management-options">
                        <summary class="bl-button bl-button-secondary" aria-label="Actions for <?= $e($lesson['title']) ?>">Actions <?= bl_visual_icon('chevron-down') ?></summary>
                        <div class="bl-management-panel">
                            <?php if($lesson['description']!==''): ?><p class="bl-management-description"><?= $e($lesson['description']) ?></p><?php endif; ?>
                            <div class="bl-actions">
                                <?php if($lesson['file_path']): ?><a class="bl-button bl-button-secondary" href="download_attachment.php?kind=lesson&amp;id=<?= $id ?>">Download file</a><?php endif; ?>
                                <a class="bl-button bl-button-secondary" href="edit_lesson.php?lesson_id=<?= $id ?>">Edit lesson</a>
                                <button class="bl-button bl-button-secondary bl-teacher-danger" type="submit" name="delete_lesson" value="<?= $id ?>" onclick="return confirm('Delete this lesson?')">Delete lesson</button>
                            </div>
                        </div>
                    </details>
                </td>
            </tr><?php endwhile; ?>
            </tbody></table>
            </div>
            <button class="bl-button bl-button-secondary bl-teacher-danger" type="submit" name="delete_multiple_lessons" id="delete_multiple_lessons" data-bl-bulk-action onclick="return confirm('Delete selected lessons?')">Delete selected lessons</button>
        </form>
        <?php endif; ?>
    </section>
    <section class="bl-card" aria-labelledby="tasks-heading">
        <h2 id="tasks-heading">Tasks</h2>
        <details class="bl-management-create" id="task-editor">
            <summary class="bl-button"><span id="task-editor-title">New task</span> <?= bl_visual_icon('chevron-down') ?></summary>
        <form method="post" enctype="multipart/form-data" action="tasks.php" id="add_task">
            <input type="hidden" name="request_key" value="<?= bin2hex(random_bytes(16)) ?>">
            <?php bl_teacher_csrf(); ?><input type="hidden" name="course_id" value="<?= (int)$course_id ?>">
            <div class="bl-teacher-field-grid">
                <div class="bl-field"><label for="task_name">Task name</label><input name="task_name" id="task_name" required maxlength="255"></div>
                <div class="bl-field"><label for="task_deadline">Deadline (optional)</label><input type="datetime-local" name="task_deadline" id="task_deadline"></div>
                <div class="bl-field"><label for="task-duration">Estimated minutes (optional)</label><input type="number" id="task-duration" name="duration_minutes" min="1" max="1440"></div>
                <div class="bl-field bl-teacher-field-wide"><label for="task_description">Description</label><textarea name="task_description" id="task_description" rows="4"></textarea></div>
                <div class="bl-field"><label for="overall_score">Overall score</label><input type="number" name="overall_score" id="overall_score" min="1" max="100" value="100" required></div>
                <div class="bl-field"><label for="task_publication">Publication</label><select name="published" id="task_publication"><option value="0">Draft</option><option value="1">Published</option></select></div>
                <div class="bl-field bl-teacher-field-wide"><label for="task_file">Task file</label><input type="file" name="task_file" id="task_file" required></div>
            </div>
            <h3>Grading criteria</h3><p class="bl-muted">Criteria weights must total 100%.</p>
            <div id="grading_criteria_container"><div class="bl-teacher-criteria"><div class="bl-field"><label>Criterion name<input name="criteria_name[]" maxlength="100" required placeholder="Criterion name"></label></div><div class="bl-field"><label>Weight (%)<input name="weight_percentage[]" type="number" min="1" max="100" required></label></div></div></div>
            <button type="button" id="add_criteria" class="bl-button bl-button-secondary">Add criterion</button>
            <div class="bl-teacher-form-actions"><button type="reset" class="bl-button bl-button-secondary">Reset</button><button type="submit" name="add_task" id="add_task_btn" class="bl-button">Add task</button></div>
        </form>
        </details>
        <?php if(!$tasks_result->num_rows): ?><p class="bl-muted">No tasks in this course yet.</p><?php else: ?>
        <form method="post" action="tasks.php" data-bl-select-rows>
            <?php bl_teacher_csrf(); ?><input type="hidden" name="course_id" value="<?= (int)$course_id ?>">
            <div class="bl-table-wrap bl-teacher-table bl-management-table" role="region" aria-label="Tasks" tabindex="0">
            <table id="teacher_task_table"><thead><tr><th scope="col">Select</th><th scope="col">Task</th><th scope="col">Deadline</th><th scope="col">Actions</th></tr></thead><tbody>
            <?php while($task=$tasks_result->fetch_assoc()): $id=(int)$task['id']; ?><tr>
                <td><input type="checkbox" name="ids[]" value="<?= $id ?>" aria-label="Select <?= $e($task['task_name']) ?>"></td>
                <td><strong><?= $e($task['task_name']) ?></strong></td>
                <td><?= $e($task['task_deadline']??'No deadline') ?></td>
                <td>
                    <details class="bl-management-options">
                        <summary class="bl-button bl-button-secondary" aria-label="Actions for <?= $e($task['task_name']) ?>">Actions <?= bl_visual_icon('chevron-down') ?></summary>
                        <div class="bl-management-panel">
                            <?php if($task['description']!==''): ?><p class="bl-management-description"><?= $e($task['description']) ?></p><?php endif; ?>
                            <div class="bl-actions">
                                <?php if($task['file_path']): ?><a class="bl-button bl-button-secondary" href="download_attachment.php?kind=task&amp;id=<?= $id ?>">Download file</a><?php endif; ?>
                                <a class="bl-button bl-button-secondary" href="edit_task.php?task_id=<?= $id ?>">Edit task</a>
                                <button type="submit" name="delete_task" value="<?= $id ?>" class="bl-button bl-button-secondary bl-teacher-danger" onclick="return confirm('Delete this task?')">Delete task</button>
                            </div>
                        </div>
                    </details>
                </td>
            </tr><?php endwhile; ?>
            </tbody></table>
            </div>
            <button type="submit" name="delete_multiple" id="delete_multiple" class="bl-button bl-button-secondary bl-teacher-danger" data-bl-bulk-action onclick="return confirm('Delete selected tasks?')">Delete selected tasks</button>
        </form>
        <?php endif; ?>
    </section>
</div>
