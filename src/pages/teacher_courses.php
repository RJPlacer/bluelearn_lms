<?php
require_once __DIR__.'/backend_review.php';
require_once __DIR__ . '/course_security.php';
bl_auth_session();
bl_auth_session();
include("connection.php");
bl_session_guard($conn, 'teacher');

$logo_location = bl_auth_logo($conn);
$teacher_id=bl_auth_id('teacher');
if (($_SERVER['REQUEST_METHOD']??'')==='POST') {
    bl_course_post();
    try {
        if (isset($_POST['add_course'])) {
            $name=bl_course_text('course_name',100); $desc=bl_course_text('course_description',255);
            // Existing schema has no unique code constraint. Serialize generation across requests.
            $lock=$conn->query("SELECT GET_LOCK('bluelearn_course_codes',5) AS acquired")->fetch_assoc();
            if ((int)$lock['acquired']!==1) { throw new RuntimeException('Course creation busy'); }
            try {
                for ($attempt=0;$attempt<30;$attempt++) {
                    $code=(string)random_int(100000,999999);
                    $stmt=$conn->prepare('SELECT id FROM courses WHERE course_code=? LIMIT 1'); $stmt->bind_param('s',$code); $stmt->execute(); $used=$stmt->get_result()->fetch_assoc(); $stmt->close();
                    if (!$used) { break; }
                }
                if ($used) { throw new RuntimeException('No course code available'); }
                $stmt=$conn->prepare('INSERT INTO courses (teacher_id,course_name,course_description,course_code) VALUES (?,?,?,?)'); $stmt->bind_param('isss',$teacher_id,$name,$desc,$code); $stmt->execute(); $stmt->close();
            } finally { $conn->query("SELECT RELEASE_LOCK('bluelearn_course_codes')"); }
            bl_course_notice('Course added successfully.');
        } elseif (isset($_POST['update_course'])) {
            $id=bl_course_id($_POST['id']??null); $conn->begin_transaction();
            $old=bl_course_owner($conn,$id,$teacher_id,true);
            $name=trim(bl_auth_post('course_name')); $desc=trim(bl_auth_post('course_description'));
            if ($name==='') { $name=$old['course_name']; } else { $name=bl_course_text('course_name',100); }
            if ($desc==='') { $desc=$old['course_description']; } else { $desc=bl_course_text('course_description',255); }
            $stmt=$conn->prepare('UPDATE courses SET course_name=?,course_description=? WHERE id=? AND teacher_id=?'); $stmt->bind_param('ssii',$name,$desc,$id,$teacher_id); $stmt->execute(); $stmt->close();
            $stmt=$conn->prepare('UPDATE enrolled_course SET course_name=?,course_desc=? WHERE course_id=? AND teacher_id=?'); $stmt->bind_param('ssii',$name,$desc,$id,$teacher_id); $stmt->execute(); $stmt->close(); $conn->commit();
            bl_course_notice('Course updated successfully.');
        } elseif (isset($_POST['delete_course'])) {
            $id=bl_course_id($_POST['id']??null); $conn->begin_transaction(); bl_course_owner($conn,$id,$teacher_id,true);
            // Avoid silent cascading deletion of academic records. Delete only empty courses.
            $stmt=$conn->prepare('SELECT (EXISTS(SELECT 1 FROM enrolled_course WHERE course_id=?) OR EXISTS(SELECT 1 FROM lessons WHERE course_id=?) OR EXISTS(SELECT 1 FROM tasks WHERE course_id=?) OR EXISTS(SELECT 1 FROM grades WHERE course_id=?) OR EXISTS(SELECT 1 FROM final_grades WHERE course_id=?)) AS occupied');
            $stmt->bind_param('iiiii',$id,$id,$id,$id,$id); $stmt->execute(); $occupied=(int)$stmt->get_result()->fetch_assoc()['occupied']; $stmt->close();
            if ($occupied) { $conn->rollback(); bl_course_notice('Courses with enrollments, lessons, tasks or grades cannot be deleted.'); bl_auth_redirect('teacher_courses.php'); }
            $stmt=$conn->prepare('DELETE FROM courses WHERE id=? AND teacher_id=?'); $stmt->bind_param('ii',$id,$teacher_id); $stmt->execute(); $stmt->close(); $conn->commit(); bl_course_notice('Empty course deleted.');
        } else { bl_course_abort(400,'Unknown course action.'); }
    } catch (Throwable $e) { $conn->rollback(); error_log('BlueLearn: course operation failed'); bl_course_notice('Course operation could not be completed. Check the course details.'); }
    bl_auth_redirect('teacher_courses.php');
}
// Pagination variables
$records_per_page = 3; // Number of courses per page
$current_page = max(1, min(100000, (int)($_GET['page'] ?? 1))); // Current page number
$offset = ($current_page - 1) * $records_per_page; // Offset for SQL query

// Fetch pagination settings for the logged-in teacher
$settings_query = "SELECT records_per_page, sort_order FROM pagination_settings WHERE teacher_id = ?";
$settings_stmt = $conn->prepare($settings_query);
$settings_stmt->bind_param("i", $teacher_id);
$settings_stmt->execute();
$settings_result = $settings_stmt->get_result();
$settings = $settings_result->fetch_assoc();

$records_per_page = max(1, min(100, (int)($settings['records_per_page'] ?? 3))); // Default to 3 if not set
$sort_order = strtoupper((string)($settings['sort_order'] ?? 'ASC')) === 'DESC' ? 'DESC' : 'ASC'; // Default to ASC if not set
$settings_stmt->close();
$offset = ($current_page - 1) * $records_per_page;

// Fetch total number of courses
$total_courses_query = "SELECT COUNT(*) AS total FROM courses WHERE teacher_id = ?";
$total_stmt = $conn->prepare($total_courses_query);
$total_stmt->bind_param("i", $teacher_id);
$total_stmt->execute();
$total_result = $total_stmt->get_result();
$total_courses = (int)$total_result->fetch_assoc()['total'];
$current_page=bl_review_page($_GET['page']??null,$total_courses,$records_per_page);
$offset=($current_page-1)*$records_per_page;

// Fetch courses for the current page
$query = "SELECT * FROM courses WHERE teacher_id = ? ORDER BY course_name $sort_order, id ASC LIMIT ? OFFSET ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("iii", $teacher_id, $records_per_page, $offset);
$stmt->execute();
$result = $stmt->get_result();

// Collect courses into an array
$courses = [];
while ($row = $result->fetch_assoc()) {
    $courses[] = $row;
}

$total_stmt->close();
$stmt->close();
$conn->close();

// Calculate total pages
$total_pages = ceil($total_courses / $records_per_page);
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
        input, textarea {
            padding-left: 10px;
        }
        .courses_cruds_container {
            display: flex;
            justify-content: center;
            align-items: center;
            height: 400px;
            /* width: 100%; */
        }
        .form-container {
            padding: 10px 15px;
            display: none;
            width: 70%;
            height: 100%;
        }
        .form-container.active {
            display: block;
        }
        .form-container input {
            margin: 1rem 0;
            font-size: 21px;
        }
        .form-container form button {
            padding: 10px 20px;
            width: 100%;
            margin: 1rem 0;
            border: none;
            cursor: pointer;
            border-radius: 10px;
            font-size: 16px;
            background-color: yellowgreen;
            color: white;
            font-weight: bold;
            transition: 0.3s ease;
        }
        .form-container button:hover {
            background-color: green;
        }
        .right_div_cruds {
            margin-top: 20px;
            width: 50%;
            text-align: center;
            height: 100%;
            padding: 2rem 0;
        }
        .right_div_cruds button {
            padding: 10px 20px;
            margin: 10px 0;
            font-size: 16px;
            width: 225px;
            background-color: #134B70;
            color: white;
            border: none;
            cursor: pointer;
            border-radius: 10px;
            transition: 0.3s ease;
        }
        .right_div_cruds button:hover {
            background-color: white;
            transform: translateY(-5px);
            color: black;
            box-shadow: 0px 0px 10px rgba(0,0,0,0.5);
        }
        #slideshow-container {
            position: relative;
            width: 100%;
            display: flex;
            justify-content: space-evenly;
            /* column-gap: 100px; */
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
            /* position: absolute;
            top: 50%; */
            /* transform: translateY(-50%); */
            background-color: white;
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
        /* .dots-container {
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
        } */
        .pagination {
            display: flex;
            justify-content: center;
            align-items: center;
            margin: 20px 0;
            /* border: 1px solid black; */
            gap: 10px; /* Add spacing between elements */
        }

        .pagination a {
            margin: 0;
            padding: 10px 15px;
            text-decoration: none;
            border: 1px solid #ccc;
            color: #134B70;
            transition: background-color 0.3s;
            border-radius: 5px;
        }

        .pagination a.active {
            font-weight: bold;
            background-color: #134B70;
            color: white;
        }

        .pagination a:hover {
            background-color: #ddd;
        }
    </style>
</head>
<?php include("get_normalmode_colors.php"); include("getUserProfile.php");?>
<body id="homebody">
    <div class="headerDiv" style="box-shadow: 0px 5px 10px <?= $bshadow?>; background-color: <?= $heading?>;">
        <img class="menuBtn" onclick="displayMenu()" src="<?=$logo_location?>">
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
<?php bl_course_notice_html(); ?>
        <div style="padding: 20px; background-color:#134B70; color: white; text-align: center;">
            <h1>Manage Courses</h1>
        </div>
        <div id='slideshow-container'>
            <div class='slides'>
                <!-- Generate slides for courses -->
                <?php
                foreach ($courses as $course) {
                    $course_id = $course['id'];
                    echo "<a class='course_box' href='manage_tasks.php?course_id=$course_id'>";
                    echo "<h2><span style='font-weight: normal;'>ID: </span>{$course['id']}</h2>";
                    echo "<h1><span style='font-weight: normal; font-size: 24px;'>Title: </span>" . htmlspecialchars((string)$course['course_name'], ENT_QUOTES, 'UTF-8') . "</h1>";
                    echo "<p style='font-size: 18px;'>" . htmlspecialchars((string)$course['course_description'], ENT_QUOTES, 'UTF-8') . "</p>";
                    echo "<h3><span style='font-weight: normal;'>CODE: </span>" . htmlspecialchars((string)$course['course_code'], ENT_QUOTES, 'UTF-8') . "</h3>";
                    echo "</a>";
                }
                ?>
            </div>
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
        <div class="courses_cruds_container">
            <!-- Add Course -->
            <div id="add" class="form-container">
                <form method="POST" action="">
<input type="hidden" name="csrf_token" value="<?= htmlspecialchars(bl_auth_csrf(), ENT_QUOTES, 'UTF-8') ?>">
                    <h1 style="text-align: center;">Add Course</h1>
                    <input type="text" name="course_name" placeholder="Course Name" required style="width: 100%; height: 40px; border-radius: 10px;">
                    <textarea name="course_description" placeholder="Course Description" rows="5" style="width: 100%; border-radius: 10px; padding-top: 10px; font-size: 21px;"></textarea>
                    <button type="submit" name="    add_course">Add Course</button>
                </form>
            </div>
            <!-- Update Course -->
            <div id="update" class="form-container">
                <form method="POST" action="">
<input type="hidden" name="csrf_token" value="<?= htmlspecialchars(bl_auth_csrf(), ENT_QUOTES, 'UTF-8') ?>">
                    <h1 style="text-align: center;">Update Course</h1>
                    <input type="number" name="id" placeholder="Course ID" required style="width: 100%; height: 40px; border-radius: 10px;">
                    <input type="text" name="course_name" placeholder="New Course Name" style="width: 100%; height: 40px; border-radius: 10px;">
                    <textarea name="course_description" placeholder="New Course Description" rows="5" style="width: 100%; border-radius: 10px; padding-top: 10px; font-size: 21px;"></textarea>
                    <button type="submit" name="update_course">Update Course</button>
                </form>
            </div>
            <!-- Delete Course -->
            <div id="delete" class="form-container">
                <form method="POST" action="">
<input type="hidden" name="csrf_token" value="<?= htmlspecialchars(bl_auth_csrf(), ENT_QUOTES, 'UTF-8') ?>">
                    <h1 style="text-align: center;">Delete Course</h1>
                    <input type="number" name="id" placeholder="Course ID" required style="width: 100%; height: 40px; border-radius: 10px;">
                    <button type="submit" name="delete_course">Delete Course</button>
                </form>
            </div>
            <!-- Buttons to toggle forms -->
            <div class="right_div_cruds">
                <p style="font-size: 24px; margin: 1rem 0;">Select Here</p>
                <button onclick="showForm('add')">Add Course</button><br>
                <button onclick="showForm('update')">Update Course</button><br>
                <button onclick="showForm('delete')">Delete Course</button><br>
            </div>
        </div>
    </div>
    <script>
        document.getElementById("add").classList.add('active');
        function showForm(formId) {
            // Hide all forms
            document.querySelectorAll('.form-container').forEach(form => form.classList.remove('active'));
            // Show the clicked form
            document.getElementById(formId).classList.add('active');
        }
    </script>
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
