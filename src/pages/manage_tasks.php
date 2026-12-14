<?php
require_once dirname(__DIR__).'/app/Support/Frontend.php';
require_once __DIR__ . '/course_security.php';
bl_auth_session();
    bl_auth_session();
    if (($_SESSION['role'] ?? '') !== 'teacher' || empty($_SESSION['teacher_id']) || empty($_SESSION['teacher_user_logged_in'])) { http_response_code(403); exit('Forbidden'); }
    if (empty($_SESSION['bluelearn_task_csrf'])) { $_SESSION['bluelearn_task_csrf'] = bin2hex(random_bytes(32)); }
    // Database connection
    include("connection.php");
bl_session_guard($conn, 'teacher');
    // include("tasks.php");
    include("get_normalmode_colors.php");
    include("getUserProfile.php");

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

    $result = mysqli_query($conn, "SELECT * FROM lms_logo");

    if (mysqli_num_rows($result) == 0) {
        echo "<script>";
        echo "window.alert('Logo not found!');";
        echo "</script>";
    } else {
        $row = mysqli_fetch_assoc($result);
        $logo_location = $row['file_path'];
    }
    // Unlock Task Functionality
    if (isset($_POST['unlock_task'])) {
        $csrf = $_POST['csrf_token'] ?? null;
        if (!is_string($csrf) || !hash_equals($_SESSION['bluelearn_task_csrf'], $csrf)) { http_response_code(403); exit('Invalid request'); }
        $task_id = $_POST['task_id'];
        $unlock_query = "UPDATE tasks SET status = 'unlocked' WHERE id = ? AND course_id = ?";
        $unlock_stmt = $conn->prepare($unlock_query);
        $unlock_stmt->bind_param("ii", $task_id, $course_id);
        if ($unlock_stmt->execute()) {
            echo "<script>alert('Task unlocked successfully!');</script>";
        } else {
            echo "<script>alert('Failed to unlock the task.');</script>";
        }
    }

    // Fetch tasks
    $tasks_query = "SELECT * FROM tasks WHERE course_id = ?";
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
    $lessons_query = "SELECT * FROM lessons WHERE course_id = ?";
    $lessons_stmt = $conn->prepare($lessons_query);
    $lessons_stmt->bind_param("i", $course_id);
    $lessons_stmt->execute();
    $lessons_result = $lessons_stmt->get_result();

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Tasks</title>
    <link rel="stylesheet" href="../css/home.css">
    <link rel="stylesheet" href="../css/manage_tasks.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Miniver&family=Poppins:ital,wght@0,400;0,600;0,700;1,400;1,500&family=Roboto:ital,wght@0,100..900;1,100..900&display=swap" rel="stylesheet">
    <script src="https://kit.fontawesome.com/7b5f352106.js" crossorigin="anonymous"></script>
    <link rel="stylesheet" href="../css/course-workspace.css">
<link rel="stylesheet" href="../css/b8-responsive.css">
<script src="../js/b8-accessibility.js" defer></script>
</head>
<body id="homebody" class="bl-b8-portal bl-course-legacy">
    <div class="headerDiv" style="box-shadow: 0px 5px 10px <?= $bshadow?>; background-color: <?= $heading?>;">
        <img class="menuBtn" onclick="displayMenu()" src="<?= bl_ui_brand_url('logo') ?>">
        <h1 id="title" style="width: 100%;">BlueLEARN Manage Tasks for <?= htmlspecialchars($course['course_name']) ?></h1>
        <div style='text-align: right; width: inherit;'>
            <img src='<?= $location?>' alt='Profile' class='profileBtn' onclick="showProfileOptions()">
        </div>
    </div>
    <div class="mainContent">
        <!--The class menuNav is for the opacity disappearing in script-->
        <div class="menuDiv" id="menuDivID">
            <a href="teacher_home.php" class="menuNav">
                <img src="../images/home_image.png" alt="dashboard" class="image_icon">
                <p>Dashboard</p>
            </a>
            <a href="teacher_courses.php" class="menuNav" id="course_div">
                <img src="../images/course_icon_2.png" alt="Course" class="image_icon">
                <p>Courses</p>
            </a>
            <a href="teacher_message.php" class="menuNav">
                <img src="../images/msg_icon.png" alt="message" class="image_icon">
                <p>Message</p>
            </a>
            <a href="teacher_grade_courses.php" class="menuNav">
                <img src="../images/grade_icon.png" alt="grade" class="image_icon">
                <p>Grade</p>
            </a>
            <a href="announcements.php" class="menuNav">
                <img src="../images/announcement_icon.png" alt="announcement" class="image_icon">
                <p>Announcements</p>
            </a>
        </div>
        <div id="profileDivID">
            <a href="teacher_account_settings.php">
                <img src="../images/profile.png" alt="dashboard" class="image_icon account_set_icon">
                <p>Account Settings</p>
            </a>
            <button id="logoutbtn" onclick="window.location.href='create_new_password.php'">
                <img src="../images/change_password_icon.png" alt="Logout" class="image_icon account_set_icon">
                <p>Change Password</p>
            </button>
            <button id="logoutbtn" onclick="window.location.href='unblock_acc.php'">
                <img src="../images/block_account_icon.webp" alt="Block" class="image_icon account_set_icon">
                <p>Block/Unblock</p>
            </button>
            <button id="logoutbtn" onclick="window.location.href='logout.php'">
                <img src="../images/logout_icon.png" alt="Logout" class="image_icon account_set_icon">
                <p>Logout</p>
            </button>
        </div>
        <div class="currentContent" id="current_c">
<nav class="bl-b4-nav" aria-label="Course navigation"><a href="teacher_courses.php">&larr; All courses</a><span>Teacher workspace</span></nav>
<?php bl_course_notice_html(); ?>
            <!--  -->
            <h2 style="padding: 1rem;">Existing Lessons</h2>
            <form method="POST" action="manage_lessons.php">
<input type="hidden" name="csrf_token" value="<?= htmlspecialchars(bl_auth_csrf(), ENT_QUOTES, 'UTF-8') ?>">
<input type="hidden" name="course_id" value="<?= (int)$course_id ?>">
                <div class="bl-b4-table" tabindex="0" role="region" aria-label="Lessons"><table id="lesson_table">
                    <thead>
                        <tr style="background-color: #134B70; color: white;">
                            <!-- <th><input type="checkbox" id="select_all">Select All</th> -->
                            <th>Action</th>
                            <th>Title</th>
                            <th>Description</th>
                            <th>File</th>
                            <th>Deadline</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($lesson = $lessons_result->fetch_assoc()): ?>
                            <tr>
                                <td><input type="checkbox" name="ids[]" value="<?= $lesson['id'] ?>"></td>
                                <td><?= htmlspecialchars($lesson['title']) ?></td>
                                <td><?= htmlspecialchars($lesson['description']) ?></td>
                                <td>
                                    <?php if ($lesson['file_path']): ?>
                                        <a href="download_attachment.php?kind=lesson&amp;id=<?= (int)$lesson['id'] ?>">Download</a>
                                    <?php else: ?>
                                        No File
                                    <?php endif; ?>
                                </td>
                                <td><?= $lesson['deadline'] ?></td>
                                <td>
                                    <a href="edit_lesson.php?lesson_id=<?= $lesson['id'] ?>">Edit</a>
                                    <button type="submit" name="delete_lesson" value="<?= (int)$lesson['id'] ?>">Delete</button>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                            <tr>
                                <td style="text-align: left;" colspan="6">
                                    <button name="delete_multiple_lessons" id="delete_multiple_lessons" class="delete_multiple">Delete Selected Lessons</button>
                                </td>
                            </tr>
                    </tbody>
                </table></div>
            </form>
            <h3 style="padding: 1rem;">Add Lesson</h3>
            <form method="POST" enctype="multipart/form-data" action="manage_lessons.php" class="lesson-table-form">
<input type="hidden" name="csrf_token" value="<?= htmlspecialchars(bl_auth_csrf(), ENT_QUOTES, 'UTF-8') ?>">
<input type="hidden" name="course_id" value="<?= (int)$course_id ?>">
                <table>
                    <tr>
                        <td colspan="2">
                            <label for="lesson_title">Lesson Title:</label>
                            <input type="text" name="lesson_title" id="lesson_title" required>
                        </td>
                        <td colspan="2">
                            <label for="lesson_deadline">Deadline (Optional):</label>
                            <input type="datetime-local" name="lesson_deadline" id="lesson_deadline"><br>
                        </td>
                    </tr>
                    <tr>
                        <td colspan="4">
                            <label for="lesson_description">Lesson Description:</label>
                        </td>
                    </tr>
                    <tr>
                        <td colspan="4">
                            <textarea name="lesson_description" id="lesson_description" required style="width: 100%; height: 100px;"></textarea><br>
                        </td>
                    </tr>
                    <tr>
                        <td colspan="4">
                            <label for="lesson_file">Upload File (Optional):</label>
                            <input type="file" name="lesson_file" id="lesson_file">
                        </td>
                    </tr>
                    <tr>
                        <td colspan="4" style="text-align: right;">
                            <button type="submit" name="add_lesson" id="add_lesson">Add Lesson</button>
                        </td>
                    </tr>
                </table>
            </form>
            <hr>
            <h2 style="padding: 1rem;">Existing Tasks</h2>
<p><a href="grading_criteria.php">Manage grading criteria</a></p>
            <form method="POST" action="tasks.php">
<input type="hidden" name="csrf_token" value="<?= htmlspecialchars(bl_auth_csrf(), ENT_QUOTES, 'UTF-8') ?>">
<input type="hidden" name="course_id" value="<?= (int)$course_id ?>">
                <div class="bl-b4-table" tabindex="0" role="region" aria-label="Tasks"><table class="tasks-table">
                    <thead>
                        <tr>
                            <th>Selected</th><th>Title</th><th>File Name</th><th>Description</th><th>Deadline</th><th>File</th><th colspan="2">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php while ($task = $tasks_result->fetch_assoc()): ?>
                        <tr class="tasks_li">
                            <td style="text-align: center;"><input type="checkbox" name="ids[]" value="<?= $task['id'] ?>" style="height: 17px; width: 17px;"></td>
                            <td><label for="title"><?= htmlspecialchars($task['task_name']) ?></label></td>
                            <td><label for="path" class="file-path" style="width: 400px;"><?= htmlspecialchars(basename((string)$task['file_path']), ENT_QUOTES, 'UTF-8') ?></label></td>
                            <td><textarea name="" id=""><?= htmlspecialchars($task['description']) ?></textarea></td>
                            <td>
                                <label for="deadline" style="width: 200px;"><?= $task['task_deadline'] ?></label>
                            </td>
                            <td>
                                <?php if ($task['file_path']): ?>
                                    <a href="download_attachment.php?kind=task&amp;id=<?= (int)$task['id'] ?>">Download</a>
                                <?php else: ?>
                                    No File
                                <?php endif; ?>
                            </td>
                            <td>
                                <button type="button" 
                                    id="<?= $task['id'] ?>" 
                                    class="update-btn"
                                    data-id="<?= $task['id'] ?>" 
                                    data-name="<?= htmlspecialchars($task['task_name'], ENT_QUOTES) ?>" 
                                    data-deadline="<?= $task['task_deadline'] ?>" 
                                    data-description="<?= htmlspecialchars($task['description'], ENT_QUOTES) ?>"
                                    data-overall="<?= $task['total_score'] ?>">Edit
                                </button>
                            </td>
                            <td style="text-align: right;">
                                <button type="submit" name="delete_task" value="<?= (int)$task['id'] ?>">Delete</button>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <!-- <div> -->
                        <tr colspan="8">
                            <td>
                                <button name="delete_multiple" id="delete_multiple" class="delete_multiple">Delete Selected Tasks</button>
                            </td>
                        </tr>
                <!-- </div> -->
                    </tbody>
                </table></div>
            </form>
            <hr>
            <h3 style="padding: 1rem;">Add & Update Task <span style="color: blue;">(To Update a Task you need to click the Update Task button first and Select by clicking Edit.)</span></h3>
            <div class="main_form_container">
                <!-- Add Task -->
                <div class="form-container" id="add_task">
                <h2 style="padding: 1rem;">Add Task</h2>
                    <form method="POST" enctype="multipart/form-data" action="tasks.php">
<input type="hidden" name="csrf_token" value="<?= htmlspecialchars(bl_auth_csrf(), ENT_QUOTES, 'UTF-8') ?>">
<input type="hidden" name="course_id" value="<?= (int)$course_id ?>">
                        <label for="task_name">Task Name:</label>
                        <input type="text" name="task_name" id="task_name" required>

                        <label for="task_deadline">Task Deadline:</label>
                        <input type="datetime-local" name="task_deadline" id="task_deadline" required><br>

                        <label for="task_description">Task Description:</label><br>
                        <textarea name="task_description" id="task_description" cols="75" rows="3"></textarea><br>

                        <label for="overall_score">Overall Score:</label>
                        <input type="number" name="overall_score" id="overall_score" min="1" max="100" value="100" required><br>

                        <label>Grading Criteria:</label><br>
                        <div id="grading_criteria_container">
                            <div class="grading-criteria">
                                <input type="text" name="criteria_name[]" placeholder="Criteria Name" required>
                                <input type="number" name="weight_percentage[]" placeholder="Weight (%)" min="1" max="100" required>
                            </div>
                        </div>
                        <button type="button" id="add_criteria">Add More Criteria</button><br>

                        <label for="task_file">Task File:</label>
                        <input type="file" name="task_file" id="task_file" required>

                        <button type="submit" name="add_task" id="add_task_btn">Add Task</button>
                        <input type="reset">
                    </form>
                </div>

                <!-- Update Task -->
                <div class="form-container" id="update_task">
                    <h2 style="padding: 1rem;">Update Task</h2>
                    <form method="POST" enctype="multipart/form-data" action="tasks.php">
<input type="hidden" name="csrf_token" value="<?= htmlspecialchars(bl_auth_csrf(), ENT_QUOTES, 'UTF-8') ?>">
<input type="hidden" name="course_id" value="<?= (int)$course_id ?>">
                        <!-- Hidden Task ID -->
                        <div style="display: none;">
                            <label for="task_id">Task ID:</label>
                            <input type="text" name="task_id" id="task_id" required>
                        </div>

                        <!-- Task Name -->
                        <label for="task_name">Task Name:</label>
                        <input type="text" name="task_name" id="task_name" required>

                        <!-- Task Deadline -->
                        <label for="task_deadline">Task Deadline:</label>
                        <input type="datetime-local" name="task_deadline" id="task_deadline" required><br>

                        <!-- Task Description -->
                        <label for="task_description">Task Description:</label><br>
                        <textarea name="task_description" id="task_description" cols="75" rows="3"></textarea><br>

                        <!-- Overall Score -->
                        <label for="overall_score">Overall Score:</label>
                        <input type="number" name="overall_score" id="overall_score" min="1" max="100" required><br>

                        <!-- Grading Criteria -->
                        <!-- <label>Grading Criteria:</label><br> -->
                        <!-- <div id="grading_criteria_container_update"> -->
                            <!-- Existing grading criteria will be populated dynamically via PHP -->
                        <!-- </div> -->
                        <!-- <button type="button" id="add_criteria_update">Add More Criteria</button><br> -->

                        <!-- Task File -->
                        <label for="task_file">Update Task File:</label>
                        <input type="file" name="task_file" id="task_file"><br>

                        <!-- Submit Buttons -->
                        <button type="submit" name="update_task" id="update_task_btn">Update Task</button>
                        <input type="reset">
                    </form>
                </div>

                <!-- Buttons to toggle forms -->
                <div class="r_task_btns_div">
                    <p style="font-size: 24px; margin: 1rem 0;">Select Here</p>
                    <button type="button" onclick="showForm('add_task')">Add Task</button><br>
                    <button type="button" onclick="showForm('update_task')">Update Task</button><br>
                </div>
            </div>
            <hr>
            <h2 style="padding: 1rem;">Locked Tasks</h2>
            <div class="bl-b4-table" tabindex="0" role="region" aria-label="Locked tasks"><table style="width: 100%; text-align: center; font-size: 21px;">
                <tr>
                    <th>Task Name</th>
                    <th>Deadline</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
                <?php while ($task = $locked_tasks_result->fetch_assoc()): ?>
                    <tr class="tasks_li">
                        <td><?= htmlspecialchars($task['task_name']) ?></td>
                        <td><?= htmlspecialchars($task['task_deadline']) ?></td>
                        <td><?= $task['status'] ?></td>
                        <td>
                            <?php if ($task['status'] === 'locked'): ?>
                                <form method="POST" style="display:inline;">
                                    <input type="hidden" name="task_id" value="<?= $task['id'] ?>">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['bluelearn_task_csrf'], ENT_QUOTES, 'UTF-8') ?>">
                                    <button type="submit" name="unlock_task" id="unlock_btn">Unlock Task</button>
                                </form>
                            <?php else: ?>
                                <button disabled id="unlock">Unlocked</button>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </table></div>
        </div>
    </div>
    <script src="../js/account_settings.js"></script>
    <script>
        // JavaScript for hiding the file path and only showing the file name
        var filePaths = document.getElementsByClassName('file-path');
        for (var i = 0; i < filePaths.length; i++) {
            var filePath = filePaths[i].textContent; // Get the full file path
            var fileName = filePath.substring(filePath.lastIndexOf('/') + 1); // Extract file name
            filePaths[i].textContent = fileName; // Display only file name
        }
        document.getElementById("add_task").classList.add('active');
        function showForm(formId) {
            // Hide all forms
            document.querySelectorAll('.form-container').forEach(form => form.classList.remove('active'));
            // Show the clicked form
            document.getElementById(formId).classList.add('active');
        }
        document.querySelectorAll('.update-btn').forEach(button => {
            button.addEventListener('click', function () {
                // Get the data attributes from the button
                const taskId = this.getAttribute('data-id');
                const taskName = this.getAttribute('data-name');
                let taskDeadline = this.getAttribute('data-deadline') || '';
                const taskDescription = this.getAttribute('data-description');
                const taskOverall = this.getAttribute('data-overall');

                // Ensure taskDeadline includes seconds
                if (taskDeadline && !taskDeadline.includes(":")) {
                    taskDeadline += ":00"; // Add seconds if missing
                }

                // Populate the update form fields
                document.querySelector('#update_task input[name="task_id"]').value = taskId; // Add a hidden input for task ID
                document.querySelector('#update_task input[name="task_name"]').value = taskName;
                document.querySelector('#update_task input[type=datetime-local]').value = taskDeadline;
                document.querySelector('#update_task textarea[name="task_description"]').value = taskDescription;
                document.querySelector('#update_task input[name="overall_score"]').value = taskOverall;

                // Show the update form
                showForm('update_task');
            });
        });
        document.getElementById('add_criteria').addEventListener('click', () => {
            const container = document.getElementById('grading_criteria_container');
            const newCriteria = document.createElement('div');
            newCriteria.className = 'grading-criteria';
            newCriteria.innerHTML = `
                <input type="text" name="criteria_name[]" placeholder="Criteria Name" required>
                <input type="number" name="weight_percentage[]" placeholder="Weight (%)" min="1" max="100" required>
            `;
            container.appendChild(newCriteria);
        });
        document.getElementById('add_criteria_update')?.addEventListener('click', () => {
            const container = document.getElementById('grading_criteria_container_update');
            const newCriteria = document.createElement('div');
            newCriteria.className = 'grading-criteria';
            newCriteria.innerHTML = `
                <input type="text" name="criteria_name[]" placeholder="Criteria Name" required>
                <input type="number" name="weight_percentage[]" placeholder="Weight (%)" min="1" max="100" required>
            `;
            container.appendChild(newCriteria);
        });
    </script>
</html>
