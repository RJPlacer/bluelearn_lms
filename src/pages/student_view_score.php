<?php
require_once __DIR__ . '/auth_security.php';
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

$result2 = mysqli_query($conn, "SELECT * FROM system_design");

if (mysqli_num_rows($result2) == 0) {
    echo "<script>";
    echo "window.alert('Bg not found!');";
    echo "</script>";
} else {
    $row2 = mysqli_fetch_assoc($result2);
    $header_bg = $row2['header_bg'];
    $left_menu_bg = $row2['left_menu_bg'];
    $right_menu_bg = $row2['right_menu_bg'];
    $body_bg = $row2['body_bg'];
    $title_color = $row2['title_color'];
    $font_color = $row2['font_color'];
    $right_font_color = $row2['right_font_color'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Learning Management</title>
    <link rel="stylesheet" href="/bluelearnlms/home.css">
    <style>
        /* When the enroll course is clicked*/
        #blurDiv {
            width: 100%;
            height: 100%;
            position: absolute;
            top: 0;
            left: 0;
            background-color: rgba(0, 0, 0, 0.5);
            display: none;
            justify-content: center;
            align-items: center;
        }
        .enroll_container {
            max-width: 400px;
            background-color: white;
            padding: 2rem 1rem;
            text-align: center;
            border-radius: 10px;
        }
        .enroll_container h1, .enroll_container p {
            padding: 1rem 0;
        }
        .enroll_container h1 {
            margin-top: 15px;
        }
        #enroll_btn {
            font-size: 18px;
            color: white;
            background-color: blue;
            width: 70%;
            padding: 0.5rem 0;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            transition: 0.3s ease;
        }
        #enroll_btn:hover {
            color: black;
            background-color: white;
            box-shadow: 0px 0px 15px rgba(0,0,0,0.5);
        }
        .enroll_container input {
            font-size: 18px;
            color: black;
            width: 70%;
            padding: 0.5rem 0;
            border: 1px solid gray;
            border-radius: 10px;
            margin: 30px 0px;
        }
        #exit_enroll {
            border: none;
            background-color: transparent;
            font-size: 24px;
            color: black;
            float: right;
            font-weight: bold;
            cursor: pointer;
            transition: 0.3s ease;
            padding: 0.5rem;
        }
        #exit_enroll:hover {
            color: red;
        }
        #course_opt {
            text-align: center;
            padding: 5px;
            display: none;
        }

        #course_opt a {
            font-size: 1.5vh;
            display: block;
        }
        #homebody {
            background-color: <?= bl_backend_color($body_bg ?? null, '#ffffff') ?>;
        }
        #menuDivID {
            background-color: <?= bl_backend_color($left_menu_bg ?? null, '#01377D') ?>;
        }
        #profileDivID {
            background-color: <?= bl_backend_color($right_menu_bg ?? null, '#ffffff') ?>;
        }
        .headerDiv {
            background-color: <?= bl_backend_color($header_bg ?? null, '#ffffff') ?>;
        }
        .headerDiv h1 {
            color: <?= bl_backend_color($title_color ?? null, '#000000') ?>;
        }
        #menuDivID a p {
            color: <?= bl_backend_color($font_color ?? null, '#ffffff') ?>;
        }
        #profileDivID a p {
            color: <?= bl_backend_color($right_font_color ?? null, '#000000') ?>;
        }
        #profileDivID button {
            color: <?= bl_backend_color($right_font_color ?? null, '#000000') ?>;
        }
    </style>
</head>
<?php include("get_normalmode_colors.php"); include("getUserProfile.php");?>
<body id="homebody">
    <div class="headerDiv" style="box-shadow: 0px 5px 10px rgba(0,0,0,0.5);">
        <img class="menuBtn" onclick="displayMenu()" src="<?= bl_review_image($logo_location ?? null) ?>">
        <h1>BlueLearn</h1>
        <div style='text-align: right; width: inherit;'>
            <img src='<?= $location?>' alt='Profile' class='profileBtn' onclick="showProfileOptions()">
        </div>
    </div>
    <div class="mainContent">
        <!--The class menuNav is for the opacity disappearing in script-->
        <div class="menuDiv" id="menuDivID" style="float: left;height: 100vh;">
            <a href="" class="menuNav">
                <img src="/bluelearnlms/pics/home_image.png" alt="dashboard" class="image_icon">
                <p>Dashboard</p>
            </a>
            <!-- <a href="" class="menuNav">
                <img src="/bluelearnlms/pics/history_icon.png" alt="History" class="image_icon">
                <p>History</p>
            </a> -->
            <a href="/bluelearnlms/student_enrolled_courses.php" class="menuNav" onclick="displayCourseOpt()" id="course_div">
                <img src="/bluelearnlms/pics/course_icon_2.png" alt="Course" class="image_icon">
                <p>Courses</p>
            </a>
            <!-- <a href="" class="menuNav">
                <img src="/bluelearnlms/pics/help_icon.png" alt="Help" class="image_icon">
                <p>Help</p>
            </a> -->
            <a href="/bluelearnlms/message.php" class="menuNav">
                <img src="/bluelearnlms/pics/msg_icon.png" alt="message" class="image_icon" style="height: 75px;">
                <p>Message</p>
            </a>
            <a href="/bluelearnlms/teacher_grading.php" class="menuNav">
                <img src="/bluelearnlms/pics/grade_icon.png" alt="grade" class="image_icon" style="height: 75px;">
                <p>Grade</p>
            </a>
        </div>
        <div id="profileDivID">
            <a href="/bluelearnlms/account_settings.php">
                <img src="/bluelearnlms/pics/profile.png" alt="dashboard" class="image_icon account_set_icon">
                <p>Account Settings</p>
            </a>
            <button id="logoutbtn" onclick="window.location.href='/bluelearnlms/create_new_stud_pass.php'">
                <img src="/bluelearnlms/pics/change_password_icon.png" alt="Logout" class="image_icon account_set_icon">
                <p>Change Password</p>
            </button>
            <button id="logoutbtn" onclick="window.location.href='/bluelearnlms/logout.php'">
                <img src="/bluelearnlms/pics/logout_icon.png" alt="Logout" class="image_icon account_set_icon">
                <p>Logout</p>
            </button>
        </div>
        <!-- <div class="currentContent" style="float: left; overflow: hidden;position: relative; z-index: 1;" id="current_c"> -->
        <div class="currentContent" style="float: left; overflow: hidden; position: relative; z-index: 1;" id="current_c">
            <h2 style="text-align: center;">Student Grades</h2>
            <table style="width: 100%; border-collapse: collapse; margin-top: 20px;">
                <thead>
                    <tr>
                        <th style="border: 1px solid #ddd; padding: 12px; text-align: center; background-color: #01377D; color: white;">Task Name</th>
                        <th style="border: 1px solid #ddd; padding: 12px; text-align: center; background-color: #01377D; color: white;">Grade</th>
                        <th style="border: 1px solid #ddd; padding: 12px; text-align: center; background-color: #01377D; color: white;">Course</th>
                        <th style="border: 1px solid #ddd; padding: 12px; text-align: center; background-color: #01377D; color: white;">Teacher</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    require_once __DIR__.'/backend_review.php';
                    $bl_student=bl_session_guard($conn,'student');
                    $bl_scores=bl_review_student_scores($conn,(int)$bl_student['id']);
                    if($bl_scores->num_rows===0): ?>
                        <tr><td colspan="4">No tasks found in your enrolled courses.</td></tr>
                    <?php else: while($bl_score=$bl_scores->fetch_assoc()): ?>
                        <tr>
                            <td><?= bl_backend_e($bl_score['task_name']) ?></td>
                            <td><?= bl_backend_e(bl_review_score_label($bl_score)) ?></td>
                            <td><?= bl_backend_e($bl_score['course_name']) ?></td>
                            <td><?= bl_backend_e($bl_score['teacher_name']) ?></td>
                        </tr>
                    <?php endwhile; endif; $bl_scores->close(); ?>
                </tbody>
            </table>
        </div>

        <!-- </div> -->
    </div>
    <script src="/bluelearnlms/account_settings.js"></script>
    <script>
        function showEnrollCourse() {
            const show = document.getElementById("blurDiv");
            show.style.display = "flex";
            show.style.zIndex = "12";
        }
        function closeEnrollCourse() {
            const show = document.getElementById("blurDiv");
            show.style.display = "none";
        }
        function displayCourseOpt() {
            const x = document.getElementById("course_opt");
            if (x.style.display === "block") {
                document.write('hhhh');
                x.style.display = "none";
            } else {
                x.style.display = "block";
            }
        }
    </script>
</body>
</html>