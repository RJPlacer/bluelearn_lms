<?php
require_once dirname(__DIR__).'/app/Support/Frontend.php';
require_once __DIR__ . '/auth_security.php';
bl_auth_session();
if (!bl_auth_id('student')) { http_response_code(403); exit('Forbidden'); }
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
        <div class="menuDiv" id="menuDivID">
            <a href="home.php" class="menuNav">
                <img src="../images/home_image.png" alt="dashboard" class="image_icon">
                <p>Dashboard</p>
            </a>
            <a href="student_enrolled_courses.php" class="menuNav" onclick="displayCourseOpt()" id="course_div">
                <img src="../images/course_icon_2.png" alt="Course" class="image_icon">
                <p>Courses</p>
            </a>
            <a href="message.php" class="menuNav">
                <img src="../images/msg_icon.png" alt="message" class="image_icon">
                <p>Message</p>
            </a>
        </div>
        <div id="profileDivID">
            <a href="account_settings.php">
                <img src="../images/profile.png" alt="dashboard" class="image_icon account_set_icon">
                <p>Account Settings</p>
            </a>
            <button id="logoutbtn" onclick="window.location.href='create_new_password.php'">
                <img src="../images/change_password_icon.png" alt="Logout" class="image_icon account_set_icon">
                <p>Change Password</p>
            </button>
            <button id="logoutbtn" onclick="window.location.href='logout.php'">
                <img src="../images/logout_icon.png" alt="Logout" class="image_icon account_set_icon">
                <p>Logout</p>
            </button>
        </div>
        <div class="currentContent" style="float: left; overflow: hidden;position: relative; z-index: 1; text-align: center; padding-top: 100px;" id="current_c">
            <div style="display: flex; align-items: center; justify-content: center; gap: 20px;">
                <img src="../images/change_password_icon.png" alt="Logout" height="50px">
                <h2>Create a New Password</h2>
            </div>
            <form action="change_password.php" method="POST" style="max-width: 400px; margin: 0 auto;" onsubmit="checkPassword(event)">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(bl_auth_csrf(), ENT_QUOTES, 'UTF-8') ?>">
                    <?php if (isset($_SESSION['bl_change_notice'])) { echo '<p role="status">' . htmlspecialchars($_SESSION['bl_change_notice'], ENT_QUOTES, 'UTF-8') . '</p>'; unset($_SESSION['bl_change_notice']); } ?>
                <div style="margin: 1.5rem 0; text-align: left;">
                    <label for="current_password" style="display: block; margin-bottom: 0.5rem;">Current Password</label>
                    <input type="password" id="current_password" name="current_password" placeholder="Enter current password" 
                        style="width: 100%; padding: 0.5rem; border-radius: 5px; border: 1px solid #ccc;" required>
                </div>
                <div style="margin: 1.5rem 0; text-align: left;">
                    <label for="new_password" style="display: block; margin-bottom: 0.5rem;">New Password</label>
                    <input type="password" id="new_password" name="new_password" placeholder="Enter new password" 
                        style="width: 100%; padding: 0.5rem; border-radius: 5px; border: 1px solid #ccc;" required>
                </div>
                <div style="margin: 1.5rem 0; text-align: left;">
                    <label for="confirm_new_password" style="display: block; margin-bottom: 0.5rem;">Confirm New Password</label>
                    <input type="password" id="confirm_new_password" name="confirm_new_password" placeholder="Enter Confirm new password" 
                        style="width: 100%; padding: 0.5rem; border-radius: 5px; border: 1px solid #ccc;" required>
                </div>
                <div style="text-align: center;">
                    <button type="submit" style="padding: 0.75rem 1.5rem; background-color: blue; color: white; border: none; border-radius: 5px; cursor: pointer; width: 100%;" name="studentNewPass">Create New Password</button>
                </div>
            </form>
        </div>
    </div>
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
            alert("Password is valid!");
            return true;
        }
    </script>
</body>
</html>