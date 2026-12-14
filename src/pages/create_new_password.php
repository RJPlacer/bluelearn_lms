<?php
require_once dirname(__DIR__).'/app/Support/Frontend.php';
require_once __DIR__ . '/auth_security.php';
bl_auth_session();
if (!bl_auth_id('teacher')) { http_response_code(403); exit('Forbidden'); }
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
        #createBtn {
            padding: 0.75rem 1.5rem;
            background-color: blue;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            width: 100%;
            transition: 0.3s ease;
        }
        #createBtn:hover {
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
        <img class="menuBtn" onclick="displayMenu()" src="<?= bl_ui_brand_url('logo') ?>">
        <h1 id="title">BlueLEARN</h1>
        <div style='text-align: right; width: inherit;'>
            <img src='<?= $location?>' alt='Profile' class='profileBtn' onclick="showProfileOptions()">
        </div>
    </div>
    <div class="mainContent">
        <!--The class menuNav is for the opacity disappearing in script-->
        <div class="menuDiv" id="menuDivID" style="float: left;height: 100vh;">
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
            <button id="logoutbtn" onclick="window.location.href='unblock_acc.php'">
                <img src="../images/block_account_icon.webp" alt="Block" class="image_icon account_set_icon">
                <p>Block/Unblock</p>
            </button>
            <button id="logoutbtn" onclick="window.location.href='logout.php'">
                <img src="../images/logout_icon.png" alt="Logout" class="image_icon account_set_icon">
                <p>Logout</p>
            </button>
        </div>
        <div class="currentContent" style="float: left; overflow: hidden;position: relative; z-index: 1; padding-top: 100px;" id="current_c">
            <div style="display: flex; align-items: center; justify-content: center; gap: 20px;">
                <img src="../images/change_password_icon.png" alt="Logout" height="50px">
                <h2>Create a New Password</h2>
            </div>
            <form action="change_password.php" method="POST" style="max-width: 400px; margin: 0 auto;" onsubmit="checkPassword(event)">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(bl_auth_csrf(), ENT_QUOTES, 'UTF-8') ?>">
                    <?php if (isset($_SESSION['bl_change_notice'])) { echo '<p role="status">' . htmlspecialchars($_SESSION['bl_change_notice'], ENT_QUOTES, 'UTF-8') . '</p>'; unset($_SESSION['bl_change_notice']); } ?>
                <div style="margin: 1.5rem 0;">
                    <label for="current_password" style="display: block; margin-bottom: 0.5rem;">Current Password</label>
                    <input type="password" id="current_password" name="current_password" placeholder="Enter current password" 
                        style="width: 100%; padding: 0.5rem; border-radius: 5px; border: 1px solid #ccc;" required>
                </div>
                <div style="margin: 1.5rem 0;">
                    <label for="new_password" style="display: block; margin-bottom: 0.5rem;">New Password</label>
                    <input type="password" id="new_password" name="new_password" placeholder="Enter new password" 
                        style="width: 100%; padding: 0.5rem; border-radius: 5px; border: 1px solid #ccc;" required>
                </div>
                <div style="margin: 1.5rem 0;">
                    <label for="confirm_new_password" style="display: block; margin-bottom: 0.5rem;">Confirm New Password</label>
                    <input type="password" id="confirm_new_password" name="confirm_new_password" placeholder="Enter Confirm new password" 
                        style="width: 100%; padding: 0.5rem; border-radius: 5px; border: 1px solid #ccc;" required>
                </div>
                <div style="text-align: center;">
                    <button type="submit" style="" name="teacherNewPass" id="createBtn">Change Password</button>
                </div>
            </form>
        </div>
    </div>
    <div id="blurDiv"></div>
    <script src="../js/account_settings.js"></script>
    <script>
        function checkPassword(event) {
            const password = document.getElementById("new_password").value;
            const confirm_password = document.getElementById("confirm_new_password").value;

            if (!(confirm_password === password)) {
                alert("Password do not Match.");
                event.preventDefault();
                return false;
            }
            // document.write(password);
            // Check password length
            if (password.length < 8) {
                alert("Password must be at least 8 characters");
                event.preventDefault();
                return false;
            }

            // Check for at least one letter in the password
            const letterPattern = /[a-zA-Z]/;
            if (!letterPattern.test(password)) {
                alert("Password must contain at least one letter");
                event.preventDefault();
                return false;
            }

            // Check for at least one number in the password
            const numberPattern = /[0-9]/;
            if (!numberPattern.test(password)) {
                alert("Password must contain at least one number");
                event.preventDefault();
                return false;
            }

            // All checks passed
            // alert("Password is valid!");
            return true;
        }
    </script>
</body>
</html>