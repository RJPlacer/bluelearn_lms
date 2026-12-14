<?php
require_once __DIR__.'/backend_review.php';
require_once __DIR__ . '/course_security.php';
bl_auth_session();
bl_auth_session();
include("connection.php");
bl_session_guard($conn, 'student');

$result = mysqli_query($conn, "SELECT * FROM lms_logo");

if ($result->num_rows > 0) {
    $row = $result->fetch_assoc();
    $logo_location = $row['file_path'];
} else {
    echo "<script>";
    echo "window.alert('Logo not found!');";
    echo "</script>";
}

$result2 = mysqli_query($conn, "SELECT * FROM system_design");

if ($result2->num_rows > 0) {
    $row2 = $result2->fetch_assoc();
    $header_bg = $row2['header_bg'];
    $left_menu_bg = $row2['left_menu_bg'];
    $right_menu_bg = $row2['right_menu_bg'];
    $body_bg = $row2['body_bg'];
    $title_color = $row2['title_color'];
    $font_color = $row2['font_color'];
    $right_font_color = $row2['right_font_color'];
} else {
    echo "<script>";
    echo "window.alert('Error loading System design');";
    echo "</script>";
}
$student_id = $_SESSION['id'];

// Pagination variables
$records_per_page = 3; // Number of courses per page
$current_page = 1; // Current page number
$offset = ($current_page - 1) * $records_per_page; // Offset for SQL query

// Fetch total number of enrolled courses
$total_courses_query = "SELECT COUNT(*) AS total FROM enrolled_course WHERE user_id = ?";
$total_stmt = $conn->prepare($total_courses_query);
$total_stmt->bind_param("i", $student_id);
$total_stmt->execute();
$total_result = $total_stmt->get_result();
$total_courses = (int)$total_result->fetch_assoc()['total'];
$current_page=bl_review_page($_GET['page']??null,$total_courses,$records_per_page);
$offset=($current_page-1)*$records_per_page;

// Fetch enrolled courses for the current page
$query = "SELECT * FROM enrolled_course WHERE user_id = ? ORDER BY enrolled_id LIMIT ? OFFSET ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("iii", $student_id, $records_per_page, $offset);
$stmt->execute();
$result3 = $stmt->get_result();

// Calculate total pages
$total_pages = ceil($total_courses / $records_per_page);

$stmt->close();
$conn->close();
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
<?php bl_course_notice_html(); ?>
            <div style="display: flex; align-items: center;">
                <img src="pics/home_icon.png" alt="Bell icon" class="content-icons"><h1 style="padding: 2%; font-size: 2.8vh;">Dashboard</h1><div style="text-align: right; width: 100%;"><button id="enroll_course_btn" onclick="showEnrollCourse()">Enroll Now!</button></div>
            </div>
            <hr style="margin-bottom: 20px;">
            <div id='courses_container'>
                
                <?php if ($result3->num_rows > 0): ?>
                    <?php while ($row = $result3->fetch_assoc()): ?>
                        <a href='student_tasks.php?course_id=<?= $row['course_id'] ?>' class='course_box'>
                            <!-- <img src="pics/profile.webp" alt="" width="100%"> -->
                            <h1><span style='font-weight: normal; font-size: 24px;'></span><?= htmlspecialchars($row['course_name']) ?></h1>
                            <p style='font-size: 18px;'><?= htmlspecialchars($row['course_desc']) ?></p>
                        </a>
                    <?php endwhile; ?>
                <?php else: ?>
                    <p>No courses enrolled yet.</p>
                <?php endif; ?>
                <?php $result3->close(); ?>
                
            </div>

            <!-- Pagination -->
            <div class="pagination">
                <?php if ($current_page > 1): ?>
                    <a href="?page=<?= $current_page - 1 ?>" class="nav-btn">Previous</a>
                <?php endif; ?>
                
                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                    <a href="?page=<?= $i ?>" class="<?= $i === $current_page ? 'active' : '' ?>"><?= $i ?></a>
                <?php endfor; ?>

                <?php if ($current_page < $total_pages): ?>
                    <a href="?page=<?= $current_page + 1 ?>" class="nav-btn">Next</a>
                <?php endif; ?>
            </div>
            <hr style="margin: 20px 0px;">
            <div style="display: flex; align-items: center;">
                <img src="pics/bell_icon.png" alt="Bell icon" class="content-icons"><h1 style="padding: 2%; font-size: 2.8vh;">Announcement</h1>
            </div>
            <hr style="margin-bottom: 20px;">
            <!-- Get announcements -->
            <?php include("connection.php"); ?>
            <?php $announcement_result = mysqli_query($conn, "SELECT * FROM announcements ORDER BY created_at DESC"); ?>
            <!-- If statement -->
            <?php if (mysqli_num_rows($announcement_result) > 0): ?>
                <!-- While statement -->
                <?php while ($announcement = mysqli_fetch_assoc($announcement_result)): ?>
                    <div class="announcement">
                        <h3><?= htmlspecialchars($announcement['title']) ?></h3>
                        <p><?= nl2br(htmlspecialchars($announcement['content'])) ?></p>
                        <p class="timestamp">Posted on: <?= date("F j, Y, g:i a", strtotime($announcement['created_at'])) ?></p>
                    </div>
                <!-- Ending while -->
                <?php endwhile; ?>
            <!-- Else statement -->
            <?php else: ?>
                <p>No announcements available at the moment.</p>
            <!-- Ending if -->
            <?php endif; ?>
            <?php $announcement_result->close(); ?>
            <?php $conn->close(); ?>
        </div>
    </div>
    <!-- Enroll Course Div -->
    <div id="blurDiv">
        <div class="enroll_container">
            <button id="exit_enroll" onclick="closeEnrollCourse()">X</button>
            <form action="enroll_course.php" method="POST">
<input type="hidden" name="csrf_token" value="<?= htmlspecialchars(bl_auth_csrf(), ENT_QUOTES, 'UTF-8') ?>">
                <h1>Course Code</h1>
                <p>Enter the course code provided by your Teacher</p>
                <hr>
                <input type="text" name="course_code" id="course_code"><br>
                <button id="enroll_btn">Enroll</button>
            </form>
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
</html>