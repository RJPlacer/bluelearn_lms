<?php
require_once __DIR__ . '/course_security.php';
bl_auth_session();
require __DIR__ . '/connection.php';
bl_session_guard($conn,'teacher'); $teacher=bl_auth_id('teacher');
$lesson_id=bl_course_id($_GET['lesson_id']??null);
$stmt=$conn->prepare('SELECT l.* FROM lessons l JOIN courses c ON c.id=l.course_id WHERE l.id=? AND c.teacher_id=?');
$stmt->bind_param('ii',$lesson_id,$teacher); $stmt->execute(); $lesson=$stmt->get_result()->fetch_assoc(); $stmt->close();
if (!$lesson) { bl_course_abort(403,'Lesson unavailable or not owned by your account.'); }
$course_id=(int)$lesson['course_id']; $_SESSION['course_id']=$course_id;
if (($_SERVER['REQUEST_METHOD']??'')==='POST') {
    bl_course_post(); if (!isset($_POST['edit_lesson']) || bl_course_id($_POST['lesson_id']??null)!==$lesson_id) { bl_course_abort(400,'Invalid lesson action.'); }
    $title=bl_course_text('title',255); $description=bl_course_text('description',65535); $deadline=bl_lesson_deadline('deadline'); $file=null;
    try {
        $file=bl_lesson_file();
        $stmt=$conn->prepare('UPDATE lessons l JOIN courses c ON c.id=l.course_id SET l.title=?,l.description=?,l.deadline=?,l.file_path=COALESCE(?,l.file_path) WHERE l.id=? AND l.course_id=? AND c.teacher_id=?');
        $stmt->bind_param('ssssiii',$title,$description,$deadline,$file,$lesson_id,$course_id,$teacher); $stmt->execute(); $stmt->close(); $file=null;
        bl_course_notice('Lesson updated.');
    } catch(Throwable $e) { bl_lesson_discard($file); error_log('BlueLearn: lesson edit failed'); bl_course_notice('Lesson could not be updated.'); }
    bl_auth_redirect('edit_lesson.php?lesson_id='.$lesson_id);
}
$logo_location=bl_auth_logo($conn);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Your Lesson</title>
    <link rel="stylesheet" href="home.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Miniver&family=Poppins:ital,wght@0,400;0,600;0,700;1,400;1,500&family=Roboto:ital,wght@0,100..900;1,100..900&display=swap" rel="stylesheet">
    <script src="https://kit.fontawesome.com/7b5f352106.js" crossorigin="anonymous"></script>
    <style>
        #back_btn {
            float: left;
            height: 50px;
            width: 35px;
            border: none;
            background-color: transparent;
            color: white;
            font-size: 36px;
            transition: 0.3s ease;
            cursor: pointer;
        }
        #back_btn:hover {
            transform: translateX(-4px);
            color: blue;
        }
        .edit-table {
            width: 100%;
            text-align: center;
        }
        .edit-table input, .edit-table textarea {font-size: 21px;}
        .edit-table thead th, .edit-table tbody td {
            padding: 1rem;
            font-size: 21px;
        }
        input[type=text] {
            border: none;
            border-bottom: 2px solid black;
        }
        .edit-table textarea {
            border-bottom: 1px solid gray;
            border-radius: 10px;
            padding: 0.5rem;
        }
        .edit_lesson {
            padding: 0.5rem 1rem;
            background-color: black;
            border-radius: 10px;
            border: none;
            font-size: 18px;
            color: #fff;
            cursor: pointer;
            transition: 0.3s ease;
        }
        .edit_lesson:hover {
            background-color: #fff;
            color: black;
        }
    </style>
</head>
<?php include("get_normalmode_colors.php"); include("getUserProfile.php");?>
<body>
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
            <a href="teacher_grade.php" class="menuNav">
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
            <button id="logoutbtn" onclick="window.location.href='forgot_password.php'">
                <img src="pics/change_password_icon.png" alt="Logout" class="image_icon account_set_icon">
                <p>Change Password</p>
            </button>
            <button id="logoutbtn" onclick="window.location.href='logout.php'">
                <img src="pics/logout_icon.png" alt="Logout" class="image_icon account_set_icon">
                <p>Logout</p>
            </button>
        </div>
        <div class="currentContent" id="current_c">
            <div style="text-align: center; color: white; background-color: #134B70; padding: 1rem;">
                <button id="back_btn" onclick="window.location.href='manage_tasks.php'">&lt;</button>
                <h1>Editing <?= htmlspecialchars($lesson['title']) ?></h1><?php bl_course_notice_html(); ?>
                <p style="padding: 0.5rem 0;">Edit your lesson here and click the Update lesson button</p>
            </div>
            <form method="POST" enctype="multipart/form-data">
<input type="hidden" name="csrf_token" value="<?= htmlspecialchars(bl_auth_csrf(), ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="lesson_id" value="<?= $lesson['id'] ?>">
                <table class="edit-table">
                    <thead>
                        <tr>
                            <th>Title</th><th>Description</th><th>Upload Lesson File (optional)</th><th>Deadline (optional)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>
                                <input type="text" name="title" id="title" value="<?= htmlspecialchars($lesson['title']) ?>" required>
                            </td>
                            <td>
                                <textarea name="description" id="description" required><?= htmlspecialchars($lesson['description']) ?></textarea>
                            </td>
                            <td>
                                <input type="file" name="lesson_file" id="lesson_file" accept=".pdf,.docx,.pptx">
                            </td>
                            <td>
                                <input type="datetime-local" name="deadline" id="deadline" value="<?= htmlspecialchars(str_replace(' ', 'T', substr($lesson['deadline'] ?? '',0,16)), ENT_QUOTES, 'UTF-8') ?>">
                            </td>
                        </tr>
                        <tr>
                            <td colspan="4" style="text-align: right;">
                                <button type="submit" name="edit_lesson" class="edit_lesson">Update Lesson</button>
                            </td>
                        </tr>
                    </tbody>
                </table>

            </form>
        </div>
    </div>
</body>
</html>

