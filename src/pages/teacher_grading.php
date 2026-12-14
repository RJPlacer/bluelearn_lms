<?php
require_once __DIR__ . '/auth_security.php';
bl_auth_session();
bl_auth_session();
if (($_SESSION['role'] ?? '') !== 'teacher' || empty($_SESSION['teacher_id']) || empty($_SESSION['teacher_user_logged_in'])) {
    http_response_code(403); exit('Forbidden');
}
$teacher_id = (int) $_SESSION['teacher_id'];
if (empty($_SESSION['bluelearn_task_csrf'])) { $_SESSION['bluelearn_task_csrf'] = bin2hex(random_bytes(32)); }
include("connection.php");
bl_session_guard($conn, 'teacher');

$result = mysqli_query($conn, "SELECT * FROM lms_logo");

if (mysqli_num_rows($result) == 0) {
    echo "<script>";
    echo "window.alert('Logo not found!');";
    echo "</script>";
} else {
    $row = mysqli_fetch_assoc($result);
    $logo_location = $row['file_path'];
}

if (!isset($_GET['chosen_id']) || $_GET['chosen_id'] === null) {
    // If chosen_id is not set, fallback to session variables
    if (!isset($_SESSION['stud_id']) || !isset($_SESSION['stud_username'])) {
        throw new Exception("Missing chosen_id and session data for student.");
    }
    $chosen_id = $_SESSION['stud_id']; // Fallback to session student ID
    $chosen_username = $_SESSION['stud_username']; // Fallback to session student username
} else {
    $chosen_id = $_GET['chosen_id']; // Get the chosen student ID from the URL
    $chosen_username = $_GET['chosen_username']; // Get the chosen student username from the URL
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

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Progress Tracker</title>
    <link rel="stylesheet" href="/bluelearnlms/home.css">
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 0;
            background-color: #f9f9f9;
            color: #333;
        }
        .content_header {
            background-color: #134B70;
            color: white;
            padding: 20px;
            text-align: center;
        }
        .container {
            padding: 20px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
        }
        table, th, td {
            border: 1px solid #ddd;
        }
        th, td {
            padding: 10px;
            text-align: left;
        }
        th {
            background-color: #134B70;
            color: white;
        }
        .status {
            padding: 5px;
            border-radius: 5px;
            color: white;
            text-align: center;
        }
        .status.pending {
            background-color: #f39c12;
        }
        .status.in-progress {
            background-color: #3498db;
        }
        .status.completed {
            background-color: #2ecc71;
        }
    </style>
</head>
<?php include("get_normalmode_colors.php"); include("getUserProfile.php"); include("getUsers.php");?>
<body id="homebody">
    <div class="headerDiv" style="box-shadow: 0px 5px 10px <?= $bshadow?>; background-color: <?= $heading?>;">
        <img class="menuBtn" onclick="displayMenu()" src="<?=$logo_location?>">
        <h1>BlueLearn</h1>
        <div style='text-align: right; width: inherit;'>
            <img src='<?= $location?>' alt='Profile' class='profileBtn' onclick="showProfileOptions()">
        </div>
    </div>
    <div class="mainContent">
        <div class="menuDiv" id="menuDivID" style="float: left;height: 100vh;">
            <a href="/bluelearnlms/teacher_home.php" class="menuNav">
                <img src="/bluelearnlms/pics/home_image.png" alt="dashboard" class="image_icon">
                <p>Dashboard</p>
            </a>
            <!-- <a href="" class="menuNav">
                <img src="/bluelearnlms/pics/history_icon.png" alt="History" class="image_icon">
                <p>History</p>
            </a> -->
            <a href="/bluelearnlms/teacher_courses.php" class="menuNav" onclick="displayCourseOpt()" id="course_div">
                <img src="/bluelearnlms/pics/course_icon_2.png" alt="Course" class="image_icon">
                <p>Courses</p>
            </a>
            <!-- <a href="" class="menuNav">
                <img src="/bluelearnlms/pics/help_icon.png" alt="Help" class="image_icon">
                <p>Help</p>
            </a> -->
            <a href="/bluelearnlms/teacher_message.php" class="menuNav">
                <img src="/bluelearnlms/pics/msg_icon.png" alt="message" class="image_icon" style="height: 75px;">
                <p>Message</p>
            </a>
            <a href="/bluelearnlms/teacher_grade_courses.php" class="menuNav">
                <img src="/bluelearnlms/pics/grade_icon.png" alt="grade" class="image_icon" style="height: 75px;">
                <p>Grade</p>
            </a>
            <a href="/bluelearnlms/announcements.php" class="menuNav">
                <img src="/bluelearnlms/pics/announcement_icon.png" alt="announcement" class="image_icon" style="height: 60px;">
                <p>Announcements</p>
            </a>
        </div>
        <div id="profileDivID">
            <a href="/bluelearnlms/teacher_account_settings.php">
                <img src="/bluelearnlms/pics/profile.png" alt="dashboard" class="image_icon account_set_icon">
                <p>Account Settings</p>
            </a>
            <button id="logoutbtn" onclick="window.location.href='/bluelearnlms/forgot_password.php'">
                <img src="/bluelearnlms/pics/change_password_icon.png" alt="Logout" class="image_icon account_set_icon">
                <p>Change Password</p>
            </button>
            <button id="logoutbtn" onclick="window.location.href='/bluelearnlms/unblock_acc.php'">
                <img src="/bluelearnlms/pics/block_account_icon.webp" alt="Block" class="image_icon account_set_icon">
                <p>Block/Unblock</p>
            </button>
            <button id="logoutbtn" onclick="window.location.href='/bluelearnlms/logout.php'">
                <img src="/bluelearnlms/pics/logout_icon.png" alt="Logout" class="image_icon account_set_icon">
                <p>Logout</p>
            </button>
        </div>
        <div class="currentContent" style="float: left; overflow: hidden;position: relative; z-index: 1;" id="current_c">
            <div class="content_header">
                <h1>Student Progress Tracker</h1>
                <p>Track tasks assigned to students and their progress.</p>
            </div>
            <div class="container">
                <h2>Student Name: <?php echo htmlspecialchars($user['fname'] . ' ' . $user['lname']); ?></h2>

                <h3>Enrolled Courses</h3>
                <table>
                    <thead>
                        <tr>
                            <th>Course Name</th>
                            <th>Description</th>
                            <th>Teacher ID</th>
                            <th>Enrolled At</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($course = $coursesResult->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($course['course_name']); ?></td>
                            <td><?php echo htmlspecialchars($course['course_desc']); ?></td>
                            <td><?php echo htmlspecialchars($course['teacher_id']); ?></td>
                            <td><?php echo htmlspecialchars($course['enrolled_at']); ?></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>

                <h3>Tasks and Grades</h3>
                <table>
                    <thead>
                        <tr>
                            <th>Task Name</th>
                            <th>Status</th>
                            <th>Grade</th>
                            <th>Created At</th>
                            <th>Description</th>
                            <th>Unlock / Locked</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($task = $tasksResult->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($task['task_name']); ?></td>
                                <td><?php echo htmlspecialchars($task['status']); ?></td>
                                <td><?php echo htmlspecialchars($task['grade']); ?></td>
                                <td><?php echo htmlspecialchars($task['created_at']); ?></td>
                                <td><?php echo htmlspecialchars($task['description']); ?></td>
                                <td>
                                    <form method="POST" action="update_task_status.php" style="display:inline;">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['bluelearn_task_csrf'], ENT_QUOTES, 'UTF-8') ?>">
                                        <input type="hidden" name="task_id" value="<?php echo $task['id']; ?>">
                                        <input type="hidden" name="new_status" value="<?php echo $task['status'] === 'locked' ? 'unlocked' : 'locked'; ?>">
                                        <button type="submit">
                                            <?php echo $task['status'] === 'locked' ? 'Unlock' : 'Lock'; ?>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <script src="/bluelearnlms/account_settings.js"></script>
</body>
</html>
