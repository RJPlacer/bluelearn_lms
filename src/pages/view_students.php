<?php
require_once dirname(__DIR__).'/app/Support/Frontend.php';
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
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Learning Management</title>
    <link rel="stylesheet" href="../css/home.css">
    <style>
        .categories_box {
            display: grid;
            grid-template-columns: auto auto auto auto auto;
            padding: 1rem;
            column-gap: 1rem;
            row-gap: 1rem;
            width: fit-content;
            margin:0 auto;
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
    </style>
<link rel="stylesheet" href="../css/b8-responsive.css">
<script src="../js/b8-accessibility.js" defer></script>
</head>
<?php include("get_normalmode_colors.php"); include("getUserProfile.php"); include("getUsers.php");?>
<body id="homebody" class="bl-b8-portal">
    <div class="headerDiv" style="box-shadow: 0px 5px 10px <?= $bshadow?>; background-color: <?= $heading?>;">
        <img class="menuBtn" onclick="displayMenu()" src="<?= bl_ui_brand_url('logo') ?>">
        <h1>BlueLearn</h1>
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
            <a href="teacher_courses.php" class="menuNav" onclick="displayCourseOpt()" id="course_div">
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
            <button id="logoutbtn" onclick="window.location.href='forgot_password.php'">
                <img src="../images/change_password_icon.png" alt="Logout" class="image_icon account_set_icon">
                <p>Change Password</p>
            </button>
            <button id="logoutbtn" onclick="window.location.href=''">
                <img src="../images/block_account_icon.webp" alt="Block" class="image_icon account_set_icon">
                <p>Block/Unblock</p>
            </button>
            <button id="logoutbtn" onclick="window.location.href='logout.php'">
                <img src="../images/logout_icon.png" alt="Logout" class="image_icon account_set_icon">
                <p>Logout</p>
            </button>
        </div>
        <div class="currentContent" id="current_c">
<?php require_once __DIR__.'/backend_security.php'; $bl_directory=bl_backend_directory($conn,bl_auth_id('teacher')); ?>
<section style="padding:1rem"><h2>Students in your courses</h2><p>Only enrollments in courses you own are shown.</p>
<?php if(!$bl_directory): ?><p>No enrolled students.</p><?php else: ?><table style="width:100%;text-align:left"><thead><tr><th>Student</th><th>Course</th><th>Action</th></tr></thead><tbody><?php foreach($bl_directory as $bl_entry): ?><tr><td><?= bl_backend_e($bl_entry['username']) ?></td><td><?= bl_backend_e($bl_entry['course_name']) ?></td><td><a href="grading_system.php?chosen_id=<?= (int)$bl_entry['id'] ?>&amp;chosen_course=<?= (int)$bl_entry['course_id'] ?>">View grades</a></td></tr><?php endforeach; ?></tbody></table><?php endif; ?></section>
        </div>
    </div>
    <div id="blurDiv"></div>
    <script src="../js/account_settings.js"></script>
</body>
</html>