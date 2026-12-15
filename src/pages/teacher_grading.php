<?php
require_once dirname(__DIR__).'/app/Support/Frontend.php';
require_once __DIR__ . '/auth_security.php';
bl_auth_session();
bl_auth_session();
if (($_SESSION['role'] ?? '') !== 'teacher' || empty($_SESSION['teacher_id']) || empty($_SESSION['teacher_user_logged_in'])) {
    http_response_code(403); exit('Forbidden');
}
$teacher_id = (int) $_SESSION['teacher_id'];
if (empty($_SESSION['bluelearn_task_csrf'])) { $_SESSION['bluelearn_task_csrf'] = bin2hex(random_bytes(32)); }
include("connection.php");
$me=bl_session_guard($conn, 'teacher');


if (!isset($_GET['chosen_id']) || $_GET['chosen_id'] === null) {
    // If chosen_id is not set, fallback to session variables
    if (!isset($_SESSION['stud_id']) || !isset($_SESSION['stud_username'])) {
        throw new Exception("Missing chosen_id and session data for student.");
    }
    $chosen_id = $_SESSION['stud_id']; // Fallback to session student ID
    $chosen_username = $_SESSION['stud_username']; // Fallback to session student username
} else {
    $chosen_id = $_GET['chosen_id']; // Get the chosen student ID from the URL
    $chosen_username = $_GET['chosen_username'] ?? ''; // Get the chosen student username from the URL
}

// Fetch student progress based on user_id (example: 1)
$user_id = filter_var($chosen_id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$user_id) { http_response_code(400); exit('Invalid student'); }

// Fetch user details
$userQuery = "SELECT u.fname, u.mname, u.lname FROM users u
              WHERE u.id = ? AND u.role = 'student' AND EXISTS (
                  SELECT 1 FROM enrolled_course ec JOIN courses c ON c.id = ec.course_id
                  WHERE ec.user_id = u.id AND c.teacher_id = ?
              )";
$stmt = $conn->prepare($userQuery);
$stmt->bind_param("ii", $user_id, $teacher_id);
$stmt->execute();
$userResult = $stmt->get_result();
$user = $userResult->fetch_assoc();
if (!$user) { http_response_code(403); exit('Forbidden'); }

// Fetch enrolled courses
$coursesQuery = "SELECT ec.course_name, ec.course_desc, c.teacher_id, ec.enrolled_at
                 FROM enrolled_course ec
                 JOIN courses c ON ec.course_id = c.id
                 WHERE ec.user_id = ? AND c.teacher_id = ?";

$stmt = $conn->prepare($coursesQuery);
$stmt->bind_param("ii", $user_id, $teacher_id);
$stmt->execute();
$coursesResult = $stmt->get_result();

// Fetch tasks and grades
$tasksQuery = "SELECT t.* FROM tasks t JOIN courses c ON c.id = t.course_id
               WHERE c.teacher_id = ? AND EXISTS (
                   SELECT 1 FROM enrolled_course ec WHERE ec.course_id = c.id AND ec.user_id = ?
               )";
$stmt = $conn->prepare($tasksQuery);
$stmt->bind_param("ii", $teacher_id, $user_id);
$stmt->execute();
$tasksResult = $stmt->get_result();

require dirname(__DIR__).'/app/Views/TeacherPage.php';
bl_teacher_page_start('teacher_grading.php',$me['username'],'Student progress tracker','Track assigned tasks and enrolled courses for the selected student.');
?>
<p><a href="view_students.php">← Student directory</a></p>
<div class="bl-teacher-stack">
    <section class="bl-card"><h2><?= bl_visual_escape($user['fname'].' '.$user['lname']) ?></h2><p class="bl-muted">Courses and tasks are limited to courses you own.</p>
        <h3>Enrolled courses</h3>
        <?php if(!$coursesResult->num_rows): ?><p class="bl-teacher-empty">No enrolled courses.</p><?php else: ?>
        <div class="bl-table-wrap bl-teacher-table" role="region" aria-label="Enrolled courses" tabindex="0"><table><thead><tr><th>Course</th><th>Description</th><th>Teacher ID</th><th>Enrolled at</th></tr></thead><tbody>
        <?php while($course=$coursesResult->fetch_assoc()): ?><tr><td><?= bl_visual_escape($course['course_name']) ?></td><td><?= bl_visual_escape($course['course_desc']) ?></td><td><?= bl_visual_escape($course['teacher_id']) ?></td><td><?= bl_visual_escape($course['enrolled_at']) ?></td></tr><?php endwhile; ?>
        </tbody></table></div><?php endif; ?>
    </section>
    <section class="bl-card"><h2>Tasks and grades</h2>
        <?php if(!$tasksResult->num_rows): ?><p class="bl-teacher-empty">No tasks assigned.</p><?php else: ?>
        <div class="bl-table-wrap bl-teacher-table" role="region" aria-label="Tasks and grades" tabindex="0"><table><thead><tr><th>Task</th><th>Status</th><th>Grade</th><th>Created at</th><th>Description</th><th>Action</th></tr></thead><tbody>
        <?php while($task=$tasksResult->fetch_assoc()): ?><tr>
            <td><?= bl_visual_escape($task['task_name']) ?></td><td><span class="bl-teacher-pill"><?= bl_visual_escape($task['status']) ?></span></td><td><?= bl_visual_escape($task['grade']??'—') ?></td><td><?= bl_visual_escape($task['created_at']) ?></td><td class="bl-teacher-desc"><?= bl_visual_escape($task['description']) ?></td>
            <td><form method="post" action="update_task_status.php"><input type="hidden" name="csrf_token" value="<?= bl_visual_escape($_SESSION['bluelearn_task_csrf']) ?>"><input type="hidden" name="task_id" value="<?= (int)$task['id'] ?>"><input type="hidden" name="new_status" value="<?= $task['status']==='locked'?'unlocked':'locked' ?>"><button class="bl-button bl-button-secondary" type="submit"><?= $task['status']==='locked'?'Unlock':'Lock' ?></button></form></td>
        </tr><?php endwhile; ?></tbody></table></div><?php endif; ?>
    </section>
</div>
<?php bl_teacher_page_end(); ?>
