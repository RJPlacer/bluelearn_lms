<?php
require_once __DIR__.'/backend_review.php';
require_once __DIR__ . '/auth_security.php';
bl_auth_session();
bl_auth_session();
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
// Fetch announcements
$announcement_result = mysqli_query($conn, "SELECT * FROM announcements ORDER BY created_at DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Learning Management</title>
    <link rel="stylesheet" href="home.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Miniver&family=Poppins:ital,wght@0,400;0,600;0,700;1,400;1,500&family=Roboto:ital,wght@0,100..900;1,100..900&display=swap" rel="stylesheet">
    <script src="https://kit.fontawesome.com/7b5f352106.js" crossorigin="anonymous"></script>
    <style>
        .categories_box {
            display: grid;
            grid-template-columns: auto auto auto auto auto;
            padding: 1rem;
            column-gap: 1rem;
            row-gap: 1rem;
            width: fit-content;
            margin:0 auto;
            overflow-y: auto;
        }
        .categories_box .box {
            height: 200px;
            width: 250px;
            border-radius: 15px;
            background-color: blue;
            display: flex;
            justify-content: center;
            align-items: center;
            color: white;
            transition: 0.3s ease;
            cursor: pointer;
            text-decoration: none;
        }
        .categories_box .box:hover {
            background-color: white;
            color: black;
            box-shadow: 0px 5px 10px rgba(0,0,0,0.5);
        }
        .announcement {
            border: 1px solid #ccc;
            border-radius: 8px;
            padding: 1rem;
            margin-bottom: 1rem;
            background-color: #f9f9f9;
        }
        .announcement h3 {
            margin: 0 0 0.5rem;
        }
        .announcement p {
            margin: 0.5rem 0;
        }
        .announcement .timestamp {
            font-size: 0.8rem;
            color: #666;
        }
        #addAnnouncementBtn {
            padding: 0.5rem 1rem;
            background-color: blue;
            color: white;
            border-radius: 10px;
            border: none;
            transition: 0.3s ease;
            cursor: pointer;
        }
        #addAnnouncementBtn:hover {
            background-color: white;
            color: black;
            box-shadow: 0px 5px 10px rgba(0,0,0,0.5);
            transform: translateY(-4px);
        }
    </style>
</head>
<?php include("get_normalmode_colors.php"); include("getUserProfile.php");?>
<body id="homebody">
    <div class="headerDiv" style="box-shadow: 0px 5px 10px <?= $bshadow?>; background-color: <?= $heading?>;">
        <img class="menuBtn" onclick="displayMenu()" src="<?= bl_review_image($logo_location ?? null) ?>">
        <h1 id="title">BlueLEARN</h1>
        <div style='text-align: right; width: inherit;'>
            <img src='<?= $location?>' alt='Profile' class='profileBtn' onclick="showProfileOptions()">
        </div>
    </div>
    <div class="mainContent">
        <!--The class menuNav is for the opacity disappearing in script-->
        <div class="menuDiv" id="menuDivID">
            <a href="teacher_home.php" class="menuNav">
                <img src="pics/home_image.png" alt="dashboard" class="image_icon">
                <p>Dashboard</p>
            </a>
            <a href="teacher_courses.php" class="menuNav" onclick="displayCourseOpt()" id="course_div">
                <img src="pics/course_icon_2.png" alt="Course" class="image_icon">
                <p>Courses</p>
            </a>
            <a href="teacher_message.php" class="menuNav">
                <img src="pics/msg_icon.png" alt="message" class="image_icon">
                <p>Message</p>
            </a>
            <a href="teacher_grade_courses.php" class="menuNav">
                <img src="pics/grade_icon.png" alt="grade" class="image_icon">
                <p>Grade</p>
            </a>
            <a href="announcements.php" class="menuNav">
                <img src="pics/announcement_icon.png" alt="announcement" class="image_icon">
                <p>Announcements</p>
            </a>
        </div>
        <div id="profileDivID">
            <a href="teacher_account_settings.php">
                <img src="pics/profile.png" alt="dashboard" class="image_icon account_set_icon">
                <p>Account Settings</p>
            </a>
            <button id="logoutbtn" onclick="window.location.href='create_new_password.php'">
                <img src="pics/change_password_icon.png" alt="Logout" class="image_icon account_set_icon">
                <p>Change Password</p>
            </button>
            <button id="logoutbtn" onclick="window.location.href='unblock_acc.php'">
                <img src="pics/block_account_icon.webp" alt="Block" class="image_icon account_set_icon">
                <p>Block/Unblock</p>
            </button>
            <button id="logoutbtn" onclick="window.location.href='logout.php'">
                <img src="pics/logout_icon.png" alt="Logout" class="image_icon account_set_icon">
                <p>Logout</p>
            </button>
        </div>
        <div class="currentContent" id="current_c">
            <div style="display: flex; align-items: center;">
                <img src="pics/home_icon.png" alt="Bell icon" class="content-icons"><h1 style="padding: 2%; font-size: 2.8vh;">Dashboard</h1>
            </div>
            <hr>
            <div class="categories_box">
                <a class="view_student_div box" href="view_students.php">
                    <h2>Students</h2>
                </a>
                <a class="encode_div box" href="teacher_grade_courses.php">
                    <h2>Grades</h2>
                </a>
                <a class="view_student_div box" href="grading_criteria.php">
                    <h2>Grading Criteria</h2>
                </a>
                <a class="course_div box" href="teacher_courses.php">
                    <h2>Course</h2>
                </a>
                <a class="change_ui_div box" href="edit_customer_page.php">
                    <h2>Course List Preferences</h2>
                </a>
                <a class="change_ui_div box" href="reports_to_print.php">
                    <h2>Administrator Reports</h2>
                </a>
            </div>
            <hr>
            <div style="display: flex; align-items: center;">
                <img src="pics/bell_icon.png" alt="Bell icon" class="content-icons"><h1 style="padding: 2%; font-size: 2.8vh;">Announcement</h1>
            </div>
            <hr>
            <?php if (mysqli_num_rows($announcement_result) > 0): ?>
                <?php while ($announcement = mysqli_fetch_assoc($announcement_result)): ?>
                    <div class="announcement">
                        <h3><?= htmlspecialchars($announcement['title']) ?></h3>
                        <p><?= nl2br(htmlspecialchars($announcement['content'])) ?></p>
                        <p class="timestamp">Posted on: <?= date("F j, Y, g:i a", strtotime($announcement['created_at'])) ?></p>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <p>No announcements available at the moment.</p>
            <?php endif; ?>
            <div style="text-align: right;">
                <button id="addAnnouncementBtn" onclick="window.location.href='announcements.php'">Add Announcement</button>
            </div>
        </div>
    </div>
    <div id="blurDiv"></div>
    <script src="account_settings.js"></script>
</body>
</html>