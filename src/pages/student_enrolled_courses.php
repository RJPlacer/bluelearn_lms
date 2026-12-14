<?php
require_once __DIR__.'/backend_review.php';
require_once __DIR__ . '/auth_security.php';
bl_auth_session();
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
$student_id = $_SESSION['id'];
// Display Courses
$query = "SELECT * FROM enrolled_course WHERE user_id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $student_id);
$stmt->execute();
$result = $stmt->get_result();

// $stmt->close();
// $conn->close();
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
        <h1 id="title">BlueLEARN</h1>
        <div style='text-align: right; width: inherit;'>
            <img src='<?= $location?>' alt='Profile' class='profileBtn' onclick="showProfileOptions()">
        </div>
    </div>
    <div class="mainContent">
        <!--The class menuNav is for the opacity disappearing in script-->
        <div class="menuDiv" id="menuDivID">
            <a href="home.php" class="menuNav">
                <img src="pics/home_image.png" alt="dashboard" class="image_icon">
                <p>Dashboard</p>
            </a>
            <a href="student_enrolled_courses.php" class="menuNav" onclick="displayCourseOpt()" id="course_div">
                <img src="pics/course_icon_2.png" alt="Course" class="image_icon">
                <p>Courses</p>
            </a>
            <a href="message.php" class="menuNav">
                <img src="pics/msg_icon.png" alt="message" class="image_icon">
                <p>Message</p>
            </a>
        </div>
        <div id="profileDivID">
            <a href="account_settings.php">
                <img src="pics/profile.png" alt="dashboard" class="image_icon account_set_icon">
                <p>Account Settings</p>
            </a>
            <button id="logoutbtn" onclick="window.location.href='create_new_stud_pass.php'">
                <img src="pics/change_password_icon.png" alt="Logout" class="image_icon account_set_icon">
                <p>Change Password</p>
            </button>
            <button id="logoutbtn" onclick="window.location.href='logout.php'">
                <img src="pics/logout_icon.png" alt="Logout" class="image_icon account_set_icon">
                <p>Logout</p>
            </button>
        </div>
        <div class="currentContent" id="current_c">
            <div style='padding: 20px; background-color:#134B70; color: white; text-align: center;'>
                <h2>My Enrolled Course</h2>
                <p style='padding: 1rem 0;'>Select a Course to view Tasks.</p>
            </div>
            <div id='courses_container'>
                <?php
                while ($row = $result->fetch_assoc()) {
                    echo "<a href='student_tasks.php?course_id={$row['course_id']}' class='course_box'>";
                    echo "<h1>" . htmlspecialchars((string)$row['course_name'], ENT_QUOTES, 'UTF-8') . "</h1>";
                    echo "<p class='course_desc'>" . htmlspecialchars((string)$row['course_desc'], ENT_QUOTES, 'UTF-8') . "</p>";
                    // echo "<h3><span style='font-weight: normal;'>CODE: </span>{$row['course_code']}</h3>";
                    echo "</a>";
                }
                ?>
            </div>
        </div>
    </div>
    <script src="account_settings.js"></script>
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
</html