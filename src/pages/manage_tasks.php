<?php
require_once dirname(__DIR__).'/app/Support/Frontend.php';
require_once __DIR__ . '/course_security.php';
require_once dirname(__DIR__).'/app/Learning/Content.php';
bl_auth_session();
    bl_auth_session();
    if (($_SESSION['role'] ?? '') !== 'teacher' || empty($_SESSION['teacher_id']) || empty($_SESSION['teacher_user_logged_in'])) { http_response_code(403); exit('Forbidden'); }
    if (empty($_SESSION['bluelearn_task_csrf'])) { $_SESSION['bluelearn_task_csrf'] = bin2hex(random_bytes(32)); }
    // Database connection
    include("connection.php");
$me=bl_session_guard($conn, 'teacher');
    // include("tasks.php");


    $teacher_id = $_SESSION['teacher_id'];

    if (!isset($_GET['course_id'])) {
        $course_id = $_SESSION['course_id'];
    } else {
        $course_id = $_GET['course_id'];
    }

    $course_id = bl_course_id($course_id);
    bl_course_owner($conn, $course_id, $teacher_id);
    $_SESSION['course_id'] = $course_id;
    // Ensure the teacher owns the course
    $course_query = "SELECT * FROM courses WHERE id = ? AND teacher_id = ?";
    $course_stmt = $conn->prepare($course_query);
    $course_stmt->bind_param("ii", $course_id, $teacher_id);
    $course_stmt->execute();
    $course_result = $course_stmt->get_result();

    if ($course_result->num_rows === 0) {
        echo "<script>alert('Unauthorized access!'); window.location.href='teacher_courses.php';</script>";
        exit;
    }
    $course = $course_result->fetch_assoc();

    // Unlock Task Functionality
    if (isset($_POST['unlock_task'])) {
        $csrf = $_POST['csrf_token'] ?? null;
        if (!is_string($csrf) || !hash_equals($_SESSION['bluelearn_task_csrf'], $csrf)) { http_response_code(403); exit('Invalid request'); }
        $task_id=bl_course_id($_POST['task_id']??null);
        try{bl_content_task_status($conn,$course_id,(int)$teacher_id,$task_id,'unlocked');bl_course_notice('Task unlocked successfully.');}
        catch(DomainException $e){bl_course_notice($e->getMessage());}
        catch(Throwable $e){error_log('BlueLearn: assignment status update failed');bl_course_notice('Task status could not be updated.');}
        bl_auth_redirect('manage_tasks.php?course_id='.$course_id);
    }

    // Fetch tasks
    $tasks_query = "SELECT * FROM tasks WHERE course_id = ? ORDER BY content_position,id";
    $tasks_stmt = $conn->prepare($tasks_query);
    $tasks_stmt->bind_param("i", $course_id);
    $tasks_stmt->execute();
    $tasks_result = $tasks_stmt->get_result();
    // Fetch locked task
    $locked_tasks_query = "SELECT * FROM tasks WHERE course_id = ? AND status = 'locked'";
    $locked_tasks_stmt = $conn->prepare($locked_tasks_query);
    $locked_tasks_stmt->bind_param("i", $course_id);
    $locked_tasks_stmt->execute();
    $locked_tasks_result = $locked_tasks_stmt->get_result();
    // Fetch lessons
    $lessons_query = "SELECT * FROM lessons WHERE course_id = ? ORDER BY content_position,id";
    $lessons_stmt = $conn->prepare($lessons_query);
    $lessons_stmt->bind_param("i", $course_id);
    $lessons_stmt->execute();
    $lessons_result = $lessons_stmt->get_result();

require dirname(__DIR__).'/app/Views/TeacherPage.php';
bl_teacher_page_start('manage_tasks.php',$me['username'],'Manage lessons & tasks',$course['course_name']);
$e='bl_visual_escape';
?>
<nav class="bl-teacher-row-actions" aria-label="Course navigation"><a class="bl-button bl-button-secondary" href="teacher_courses.php">← All courses</a><a class="bl-button bl-button-secondary" href="teacher_content.php?course_id=<?= (int)$course_id ?>">Content management</a><a class="bl-button bl-button-secondary" href="grading_criteria.php">Grading criteria</a></nav>
<?php bl_course_notice_html(); ?>
<div class="bl-teacher-stack" style="margin-top:1rem">
    <section class="bl-card" aria-labelledby="lessons-heading">
        <h2 id="lessons-heading">Lessons</h2>
        <details class="bl-management-create" id="add-lesson">
            <summary class="bl-button"><?= bl_visual_icon('plus') ?> New lesson</summary>
        <form method="post" enctype="multipart/form-data" action="manage_lessons.php">
            <?php bl_teacher_csrf(); ?><input type="hidden" name="course_id" value="<?= (int)$course_id ?>">
            <div class="bl-teacher-field-grid">
                <div class="bl-field"><label for="lesson_title">Lesson title</label><input name="lesson_title" id="lesson_title" required maxlength="255"></div>
                <div class="bl-field"><label for="lesson_deadline">Deadline (optional)</label><input type="datetime-local" name="lesson_deadline" id="lesson_deadline"></div>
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
            <?php bl_teacher_csrf(); ?><input type="hidden" name="course_id" value="<?= (int)$course_id ?>">
            <div class="bl-teacher-field-grid">
                <div class="bl-field"><label for="task_name">Task name</label><input name="task_name" id="task_name" required maxlength="255"></div>
                <div class="bl-field"><label for="task_deadline">Deadline</label><input type="datetime-local" name="task_deadline" id="task_deadline" required></div>
                <div class="bl-field bl-teacher-field-wide"><label for="task_description">Description</label><textarea name="task_description" id="task_description" rows="4"></textarea></div>
                <div class="bl-field"><label for="overall_score">Overall score</label><input type="number" name="overall_score" id="overall_score" min="1" max="100" value="100" required></div>
                <div class="bl-field"><label for="task_publication">Publication</label><select name="published" id="task_publication"><option value="0">Draft</option><option value="1">Published</option></select></div>
                <div class="bl-field bl-teacher-field-wide"><label for="task_file">Task file</label><input type="file" name="task_file" id="task_file" required></div>
            </div>
            <h3>Grading criteria</h3><p class="bl-muted">Criteria weights must total 100%.</p>
            <div id="grading_criteria_container"><div class="bl-teacher-criteria"><div class="bl-field"><label>Criterion name<input name="criteria_name[]" required placeholder="Criterion name"></label></div><div class="bl-field"><label>Weight (%)<input name="weight_percentage[]" type="number" min="1" max="100" required></label></div></div></div>
            <button type="button" id="add_criteria" class="bl-button bl-button-secondary">Add criterion</button>
            <div class="bl-teacher-form-actions"><button type="reset" class="bl-button bl-button-secondary">Reset</button><button type="submit" name="add_task" id="add_task_btn" class="bl-button">Add task</button></div>
        </form>
        <form method="post" enctype="multipart/form-data" action="tasks.php" id="update_task" hidden>
            <?php bl_teacher_csrf(); ?><input type="hidden" name="course_id" value="<?= (int)$course_id ?>"><input type="hidden" name="task_id" id="task_id">
            <div class="bl-teacher-field-grid">
                <div class="bl-field"><label for="edit_task_name">Task name</label><input name="task_name" id="edit_task_name" required maxlength="255"></div>
                <div class="bl-field"><label for="edit_task_deadline">Deadline</label><input type="datetime-local" name="task_deadline" id="edit_task_deadline" required></div>
                <div class="bl-field bl-teacher-field-wide"><label for="edit_task_description">Description</label><textarea name="task_description" id="edit_task_description" rows="4"></textarea></div>
                <div class="bl-field"><label for="edit_overall_score">Overall score</label><input type="number" name="overall_score" id="edit_overall_score" min="1" max="100" required></div>
                <div class="bl-field"><label for="edit_task_file">Replace file (optional)</label><input type="file" name="task_file" id="edit_task_file"></div>
            </div><p class="bl-muted">Existing grading criteria are preserved.</p>
            <div class="bl-teacher-form-actions"><button type="button" class="bl-button bl-button-secondary" id="cancel-task-edit">Cancel edit</button><button type="submit" name="update_task" id="update_task_btn" class="bl-button">Update task</button></div>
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
                                <button type="button" class="bl-button bl-button-secondary update-btn" data-id="<?= $id ?>" data-name="<?= $e($task['task_name']) ?>" data-deadline="<?= $e($task['task_deadline']) ?>" data-description="<?= $e($task['description']) ?>" data-overall="<?= (int)$task['total_score'] ?>">Edit task</button>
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
    <?php if($locked_tasks_result->num_rows): ?><details class="bl-card bl-management-options">
        <summary class="bl-button bl-button-secondary">Locked tasks (<?= $locked_tasks_result->num_rows ?>) <?= bl_visual_icon('chevron-down') ?></summary>
        <div class="bl-table-wrap bl-teacher-table" role="region" aria-label="Locked tasks" tabindex="0"><table><thead><tr><th>Task</th><th>Deadline</th><th>Status</th><th>Action</th></tr></thead><tbody>
        <?php while($task=$locked_tasks_result->fetch_assoc()): ?><tr><td><?= $e($task['task_name']) ?></td><td><?= $e($task['task_deadline']) ?></td><td><span class="bl-teacher-pill"><?= $e($task['status']) ?></span></td><td><form method="post"><input type="hidden" name="task_id" value="<?= (int)$task['id'] ?>"><input type="hidden" name="csrf_token" value="<?= $e($_SESSION['bluelearn_task_csrf']) ?>"><button type="submit" name="unlock_task" class="bl-button bl-button-secondary">Unlock task</button></form></td></tr><?php endwhile; ?>
        </tbody></table></div>
    </details><?php endif; ?>
</div>
<?php bl_teacher_page_end(); ?>
