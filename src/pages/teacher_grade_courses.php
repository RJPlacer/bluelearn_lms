<?php
require_once __DIR__.'/backend_review.php';
require_once __DIR__ . '/auth_security.php';
bl_auth_session();
bl_auth_session();
include("connection.php");
bl_session_guard($conn, 'teacher');
include("get_normalmode_colors.php"); include("getUserProfile.php");
$result = mysqli_query($conn, "SELECT * FROM lms_logo");

if (mysqli_num_rows($result) == 0) {
    echo "<script>";
    echo "window.alert('Logo not found!');";
    echo "</script>";
} else {
    $row = mysqli_fetch_assoc($result);
    $logo_location = $row['file_path'];
}
$teacher_id = $_SESSION['teacher_id'];

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') { http_response_code(405); header('Allow: GET'); exit('Use the course management page.'); }

$autoSlideResult = mysqli_query($conn, "SELECT is_auto_slide FROM system_design LIMIT 1");
$is_auto_slide = 0; // Default to manual if not set
if ($autoSlideResult && mysqli_num_rows($autoSlideResult) > 0) {
    $row = mysqli_fetch_assoc($autoSlideResult);
    $is_auto_slide = $row['is_auto_slide'];
}

// Display Courses
$query = "SELECT * FROM courses WHERE teacher_id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $teacher_id);
$stmt->execute();
$result = $stmt->get_result();

// Collect courses into an array for slides
$courses = [];
while ($row = $result->fetch_assoc()) {
    $courses[] = $row;
}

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
        #slideshow-container {
            position: relative;
            width: 100%;
            overflow: hidden;
        }
        .slides {
            display: flex;
            transition: transform 0.5s ease-in-out;
        }
        .slide {
            display: flex;
            justify-content: space-around;
            width: 100%;
            flex-shrink: 0;
        }
        .course_box {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            height: 250px;
            width: 300px;
            background-color: blue;
            color: white;
            padding: 10px;
            border-radius: 20px;
            box-shadow: 0 5px 10px rgba(0, 0, 0, 0.5);
            text-decoration: none;
            transition: 0.3s ease;
            margin: 10px;
        }
        .course_box:hover {
            background-color: white;
            color: black;
        }
        .course_box h2, .course_box h1, .course_box p, .course_box h3 {
            padding: 0.5rem 0;
        }
        .nav-btn {
            position: absolute;
            top: 50%;
            transform: translateY(-50%);
            background-color: rgba(0, 0, 0, 0.5);
            color: white;
            border: none;
            padding: 10px;
            cursor: pointer;
            z-index: 100;
        }
        .nav-btn.left {
            left: 10px;
        }
        .nav-btn.right {
            right: 10px;
        }
        .dots-container {
            text-align: center;
            margin-top: 10px;
        }
        .dot {
            display: inline-block;
            width: 15px;
            height: 15px;
            margin: 5px;
            background-color: #bbb;
            border-radius: 50%;
            cursor: pointer;
            transition: background-color 0.3s ease;
        }
        .dot.active {
            background-color: #134B70;
        }
    </style>
</head>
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
        <div id="profileDivID" style="z-index: 10;">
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
        <div style="padding: 20px; background-color:#134B70; color: white; text-align: center;">
            <h1>Select a Course to View Student Grades</h1>
        </div>
        <div id='slideshow-container' style="z-index: 1;">
            <div class='slides'>
                <!-- Generate slides with 3 courses each -->
                <?php
                for ($i = 0; $i < count($courses); $i += 3) {
                    echo "<div class='slide'>";
                    for ($j = $i; $j < $i + 3 && $j < count($courses); $j++) {
                        $course = $courses[$j];
                        echo "<a href='teacher_grade.php?course_id={$course['id']}' class='course_box'>";
                        echo "<h2><span style='font-weight: normal;'>ID: </span>{$course['id']}</h2>";
                        echo "<h1><span style='font-weight: normal; font-size: 24px;'>Title: </span>" . htmlspecialchars((string)$course['course_name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . "</h1>";
                        echo "<p style='font-size: 18px;'>" . htmlspecialchars((string)$course['course_description'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . "</p>";
                        echo "<h3><span style='font-weight: normal;'>CODE: </span>" . htmlspecialchars((string)$course['course_code'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . "</h3>";
                        echo "</a>";
                    }
                    echo "</div>";
                }
                ?>
            </div><!-- End of slides -->
            <button class='nav-btn left' onclick='changeSlide(-1)'>&lt;</button>
            <button class='nav-btn right' onclick='changeSlide(1)'>&gt;</button>
        </div>
        <!-- Dots for slide navigation -->
        <div id="dots-container" class="dots-container">
            <?php
            $totalSlides = ceil(count($courses) / 3);
            for ($i = 0; $i < $totalSlides; $i++) {
                echo "<span class='dot' onclick='goToSlide($i)'></span>";
            }
            ?>
        </div>
    </div>
    <script>
        let currentSlide = 0;
        let autoSlide = <?= $is_auto_slide ?>;
        let autoSlideInterval;

        function changeSlide(direction) {
            const slides = document.querySelector('.slides');
            const totalSlides = slides.children.length;
            currentSlide = (currentSlide + direction + totalSlides) % totalSlides;
            updateSlide();
        }

        function goToSlide(slideIndex) {
            currentSlide = slideIndex;
            updateSlide();
        }

        function updateSlide() {
            const slides = document.querySelector('.slides');
            const dots = document.querySelectorAll('.dot');
            slides.style.transform = `translateX(-${currentSlide * 100}%)`;
            
            dots.forEach((dot, index) => {
                dot.classList.toggle('active', index === currentSlide);
            });
        }

        function startAutoSlide() {
            autoSlideInterval = setInterval(() => {
                changeSlide(1);
            }, 5000); // 5 seconds delay
        }

        function stopAutoSlide() {
            clearInterval(autoSlideInterval);
        }

        // Initialize the slideshow
        document.addEventListener('DOMContentLoaded', () => {
            updateSlide();
            if (autoSlide) {
                startAutoSlide();
            }

            // Pause auto-slide on manual navigation
            document.querySelector('.nav-btn.left').addEventListener('click', () => stopAutoSlide());
            document.querySelector('.nav-btn.right').addEventListener('click', () => stopAutoSlide());
        });
    </script>
    <script src="account_settings.js"></script>
</body>
</html>
