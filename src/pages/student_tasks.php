<?php
require_once dirname(__DIR__).'/app/Support/Frontend.php';
require_once __DIR__ . '/course_security.php';
bl_auth_session();
    // Start session
    bl_auth_session();
    include("connection.php");
bl_session_guard($conn, 'student');

    $result = mysqli_query($conn, "SELECT * FROM lms_logo");

    if (mysqli_num_rows($result) == 0) {
        echo "<script>";
        echo "window.alert('Logo not found!');";
        echo "</script>";
    } else {
        $row = mysqli_fetch_assoc($result);
        $logo_location = $row['file_path'];
    }
    
    $user_id = $_SESSION['id']; // Current student's user ID
    $course_id = bl_course_context();
    bl_course_member($conn, $course_id, $user_id);
    $_SESSION['course_id'] = $course_id;

    // Fetch course data
    $course_query = "SELECT * FROM courses WHERE id = ?";
    $course_stmt = $conn->prepare($course_query);
    $course_stmt->bind_param("i", $course_id);
    $course_stmt->execute();
    $course_result = $course_stmt->get_result();
    $course = $course_result->fetch_assoc();

    // Fetch lesson data
    $lesson_query = "SELECT * FROM lessons WHERE course_id = ?";
    $lesson_stmt = $conn->prepare($lesson_query);
    $lesson_stmt->bind_param("i", $course_id);
    $lesson_stmt->execute();
    $lesson_result = $lesson_stmt->get_result();
    
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        require_once __DIR__.'/task_security.php';
        if (!isset($_POST['submit_task'])) { bl_course_abort(400,'Unknown submission action.'); }
        bl_task_submit($conn,$course_id,$user_id);
    }
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Students</title>
    <link rel="stylesheet" href="../css/home.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Miniver&family=Poppins:ital,wght@0,400;0,600;0,700;1,400;1,500&family=Roboto:ital,wght@0,100..900;1,100..900&display=swap" rel="stylesheet">
    <script src="https://kit.fontawesome.com/7b5f352106.js" crossorigin="anonymous"></script>
    <style>
        #task_file::file-selector-button {
            padding: 10px 20px;
            color: white;
            background-color: blue;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
            transition: 0.3s ease;
        }
        #task_file::file-selector-button:hover {
            background-color: #0056b3;
        }
        #task_file {
            font-size: 18px;
            padding: 1rem;
        }
        #add_task_btn {
            padding: 10px 20px;
            color: white;
            background-color: black;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
            transition: 0.3s ease;
        }
        #delete_task_btn {
            padding: 10px 20px;
            color: white;
            background-color: red;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
            transition: 0.3s ease;
            margin-left: 15px;
        }
        form label {
            font-size: 21px;
        }
        form input[type=text], form input[type=date], form textarea {
            font-size: 21px;
            padding: 0.5rem;
            border-radius: 10px;
        }
        #student_task_table, #student_lessons_table {
            width: 100%;
            border-collapse: collapse;
        }
        #student_task_table th, #student_lessons_table th {
            background-color: #01377D;
            color: white;
            padding: 0.5rem 1rem;
            border-collapse: collapse;
        }
        #student_task_table td, #student_lessons_table td {
            padding: 0.5rem 1rem;
            border-collapse: collapse;
        }
        .sub_title {
            margin: 1rem 0;
        }
        .custom-file-input::file-selector-button {
            padding: 10px 20px;
            color: white;
            background-color: blue;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
            transition: 0.3s ease;
        }
        .custom-file-input::file-selector-button:hover {
            background-color: aliceblue;
            color: black;
            /* box-shadow: 0px 5px 10px rgba(0,0,0,0.5); */
        }
       
        #uploadBtn {
            background-color: black;
            color: white;
            padding: 0.8rem 1.5rem;
            border-radius: 10px;
            border: none;
            cursor: pointer;
            transition: 0.3s ease;
        }
        #uploadBtn:hover {
            background-color: white;
            color: black;
            box-shadow: 0px 5px 10px rgba(0,0,0,0.5);
        }
        #progress-bar-container {
            width: 100%;
            background-color: green;
            border-radius: 10px;
            margin: 1rem 0;
            overflow: hidden;
            padding: 3px;
        }

        #progress-bar {
            width: 0;
            height: 30px;
            background-color: #4CAF50;
            text-align: center;
            line-height: 30px;
            color: white;
            transition: width 0.5s ease-in-out;
            border-radius: 6px;
        }
    </style>
    <link rel="stylesheet" href="../css/course-workspace.css">
<link rel="stylesheet" href="../css/b8-responsive.css">
<script src="../js/b8-accessibility.js" defer></script>
</head>
<?php include("get_normalmode_colors.php"); include("getUserProfile.php");?>
<body id="homebody" class="bl-b8-portal bl-course-legacy">
    <div class="headerDiv" style="box-shadow: 0px 5px 10px <?= $bshadow?>; background-color: <?= $heading?>;">
        <img class="menuBtn" onclick="displayMenu()" src="<?= bl_ui_brand_url('logo') ?>">
        <h1 id="title">BlueLEARN</h1>
        <div style='text-align: right; width: inherit;'>
            <img src='<?= $location?>' alt='Profile' class='profileBtn' onclick="showProfileOptions()">
        </div>
    </div>
    <div class="mainContent">
        <!--The class menuNav is for the opacity disappearing in script-->
        <div class="menuDiv" id="menuDivID">
            <a href="home.php" class="menuNav">
                <img src="../images/home_image.png" alt="dashboard" class="image_icon">
                <p>Dashboard</p>
            </a>
            <a href="student_enrolled_courses.php" class="menuNav" id="course_div">
                <img src="../images/course_icon_2.png" alt="Course" class="image_icon">
                <p>Courses</p>
            </a>
            <a href="message.php" class="menuNav">
                <img src="../images/msg_icon.png" alt="message" class="image_icon">
                <p>Message</p>
            </a>
        </div>
        <div id="profileDivID">
            <a href="account_settings.php">
                <img src="../images/profile.png" alt="dashboard" class="image_icon account_set_icon">
                <p>Account Settings</p>
            </a>
            <button id="logoutbtn" onclick="window.location.href='create_new_stud_pass.php'">
                <img src="../images/change_password_icon.png" alt="Logout" class="image_icon account_set_icon">
                <p>Change Password</p>
            </button>
            <button id="logoutbtn" onclick="window.location.href='logout.php'">
                <img src="../images/logout_icon.png" alt="Logout" class="image_icon account_set_icon">
                <p>Logout</p>
            </button>
        </div>
        <div class="currentContent" id="current_c">
<nav class="bl-b4-nav" aria-label="Course navigation"><a href="student_enrolled_courses.php">&larr; All courses</a><span>Student workspace</span></nav><?php bl_course_notice_html(); ?>
            <div style="text-align: center; color: white; background-color: #134B70; padding: 1rem; font-size: 14px;">
                <h1>Manage Tasks for <?= htmlspecialchars($course['course_name']) ?></h1>
                <p style="padding: 0.5rem 0;">View your Tasks and Submit your file before the Deadline</p>
            </div>
            <div class="tasks-container">
            <h3 class="sub_title" style="padding: 1rem;">Your Lessons</h3>
                <div class="bl-b4-table" tabindex="0" role="region" aria-label="Lessons"><table cellpadding="10" id="student_lessons_table">
                    <thead>
                        <tr>
                            <th>Title</th>
                            <th>Description</th>
                            <th>Created At</th>
                            <th>Deadline</th>
                            <th>File</th>
                            <!-- <th>Score</th> -->
                            <th>---</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if ($lesson_result->num_rows > 0): ?>
                        <?php while ($lessons = $lesson_result->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($lessons['title']); ?></td>
                                <td><?php echo htmlspecialchars($lessons['description']); ?></td>
                                <td><?php echo htmlspecialchars($lessons['created_at']); ?></td>
                                <td><?php echo htmlspecialchars($lessons['deadline']); ?></td>
                                <td><?php echo htmlspecialchars($lessons['file_path'] ?? 'No File Submitted'); ?></td>
                                <td><?php if (!empty($lessons['file_path'])): ?><a href="download_attachment.php?kind=lesson&amp;id=<?= (int)$lessons['id'] ?>">Download</a><?php else: ?>No attachment<?php endif; ?></td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" style="padding: 1rem; text-align: center; font-size: 18px; background-color: pink; font-weight: bold;border: 1px solid red; color: firebrick;">No Lessons found.</td>
                        </tr>
                    <?php endif; ?>
                    </tbody>
                </table></div>
            <h3 class="sub_title" style="padding: 1rem;">Your Tasks</h3>
                <!-- Fetch tasks with submissions -->
                <?php
                $sql = "
                    SELECT t.id AS task_id, t.task_name, t.description, t.task_deadline, t.status, t.created_at,
                    ts.id, ts.file_path, ts.submitted_at, ts.grade, t.file_path AS task_attachment
                    FROM tasks t
                    LEFT JOIN task_submissions ts ON t.id = ts.task_id AND ts.user_id = ?
                    WHERE t.course_id = ?
                    ORDER BY t.task_deadline ASC
                ";
                $tasks_stmt = $conn->prepare($sql);
                $tasks_stmt->bind_param("ii", $user_id, $course_id);
                $tasks_stmt->execute();
                $tasks_result = $tasks_stmt->get_result();
                // Display tasks in table
                ?>
                <div class="bl-b4-table" tabindex="0" role="region" aria-label="Tasks"><table cellpadding="10" id="student_task_table">
                    <thead>
                        <tr>
                            <th>Task Name</th>
                            <th>Description</th>
                            <th>Created At</th>
                            <th>Deadline</th>
                            <th>Status</th>
                            <th>Score</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if ($tasks_result->num_rows > 0): ?>
                        <?php while ($task = $tasks_result->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($task['task_name']); ?></td>
                                <td><?php echo htmlspecialchars($task['description']); ?></td>
                                <td><?php echo htmlspecialchars($task['created_at']); ?></td>
                                <td><?php echo htmlspecialchars($task['task_deadline']); ?></td>
                                <td><?php echo htmlspecialchars($task['status']); ?></td>
                                <td><?php echo htmlspecialchars($task['grade'] ?? 'Not Graded'); ?></td>
                                <td>
                                <?php if (!empty($task['task_attachment'])): ?><p><a href="download_attachment.php?kind=task&amp;id=<?= (int)$task['task_id'] ?>">Download task instructions</a></p><?php endif; ?>
                                <?php if (!empty($task['id']) && !empty($task['file_path'])): ?><p><a href="download_attachment.php?kind=submission&amp;id=<?= (int)$task['id'] ?>">Download your submission</a></p><?php endif; ?>
                                <?php if ($task['status'] === 'locked'): ?>
                                    <h3 style="color: red;">Submission is Locked</h3>
                                <?php elseif (!empty($task['task_deadline']) && strtotime($task['task_deadline']) < time() && empty($task['file_path'])): ?>
<h3>Submission deadline passed</h3>
<?php elseif (empty($task['file_path'])): ?>
                                <!-- File not submitted -->
                                <form method="POST" enctype="multipart/form-data">
<input type="hidden" name="csrf_token" value="<?= htmlspecialchars(bl_auth_csrf(), ENT_QUOTES, 'UTF-8') ?>">
<input type="hidden" name="course_id" value="<?= (int)$course_id ?>">
                                    <input type="hidden" name="task_id" value="<?= htmlspecialchars($task['task_id']) ?>">
                                    <input type="file" name="submission_file" required class="custom-file-input">
                                    <button type="submit" name="submit_task" id="uploadBtn">Submit File</button>
                                </form>
                                <?php else: ?>
                                    <!-- File already submitted -->
                                    <h3 style="color: green;">File already submitted</h3>
                                <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7">No tasks found.</td>
                        </tr>
                    <?php endif; ?>
                    </tbody>
                </table></div>
                <div class="progress-container">
                    <h2 class="sub_title" style="padding: 1rem;">Your Progress</h2>
                    <?php
                    // Calculate progress
                    $total_tasks_query = "SELECT COUNT(*) as total_tasks FROM tasks WHERE course_id = ?";
                    $total_tasks_stmt = $conn->prepare($total_tasks_query);
                    $total_tasks_stmt->bind_param("i", $course_id);
                    $total_tasks_stmt->execute();
                    $total_tasks_result = $total_tasks_stmt->get_result();
                    $total_tasks = $total_tasks_result->fetch_assoc()['total_tasks'];

                    $submitted_tasks_query = "
                        SELECT COUNT(DISTINCT ts.task_id) as submitted_tasks 
                        FROM task_submissions ts 
                        JOIN tasks t ON ts.task_id = t.id 
                        WHERE ts.user_id = ? AND t.course_id = ?
                    ";
                    $submitted_tasks_stmt = $conn->prepare($submitted_tasks_query);
                    $submitted_tasks_stmt->bind_param("ii", $user_id, $course_id);
                    $submitted_tasks_stmt->execute();
                    $submitted_tasks_result = $submitted_tasks_stmt->get_result();
                    $submitted_tasks = $submitted_tasks_result->fetch_assoc()['submitted_tasks'];

                    $progress_percentage = ($total_tasks > 0) ? ($submitted_tasks / $total_tasks) * 100 : 0;
                    ?>
                    <div id="progress-bar-container">
                        <div id="progress-bar" style="width: <?= $progress_percentage ?>%;"><?= round($progress_percentage, 2) ?>%</div>
                    </div>
                    <p>Tasks Completed: <?= $submitted_tasks ?> / <?= $total_tasks ?></p>
                </div>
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
    </script>
</html>
