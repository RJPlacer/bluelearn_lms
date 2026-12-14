<?php
require_once dirname(__DIR__).'/app/Support/Frontend.php';
require_once __DIR__.'/backend_security.php';
require_once __DIR__ . '/auth_security.php';
bl_auth_session();
bl_auth_session();
include("connection.php");
bl_session_guard($conn, 'teacher');
include("get_normalmode_colors.php");
include("getUserProfile.php");

$result = mysqli_query($conn, "SELECT * FROM lms_logo");

if (mysqli_num_rows($result) == 0) {
    echo "<script>";
    echo "window.alert('Logo not found!');";
    echo "</script>";
} else {
    $row = mysqli_fetch_assoc($result);
    $logo_location = $row['file_path'];
}
if (isset($_POST['upload'])) { bl_backend_profile_photo($conn,bl_session_guard($conn,'teacher'),'custom-file-input','teacher_account_settings.php'); }
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Account Settings</title>
    <link rel="stylesheet" href="../css/home.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Miniver&family=Poppins:ital,wght@0,400;0,600;0,700;1,400;1,500&family=Roboto:ital,wght@0,100..900;1,100..900&display=swap" rel="stylesheet">
    <script src="https://kit.fontawesome.com/7b5f352106.js" crossorigin="anonymous"></script>
    <script src="../js/jquery-3.7.1.min.js"></script>
<link rel="stylesheet" href="../css/b8-responsive.css">
<script src="../js/b8-accessibility.js" defer></script>
</head>
<style>
    .custom-file-input::file-selector-button, #uploadfile, #saveBtn {
        padding: 10px 20px;
        color: <?= $file_txt?>;
        background-color: <?= $filebtn?>;
        border: none;
        border-radius: 5px;
        cursor: pointer;
        font-size: 16px;
        transition: background-color 0.3s ease;
    }

    .custom-file-input::file-selector-button:hover, #uploadfile:hover, #saveBtn:hover {
        background-color: #0056b3;
    }

    .dynamic_bg::file-selector-button {
        background-color: black;
    }
    #bgcolor_div {
        padding: 10px 20px;
    }
    #upload {
        padding: 10px 70px;
        color: #01377D;
        background-color: #bef5ff;
        border: none;
        border-radius: 5px;
        cursor: pointer;
        font-size: 16px;
        font-weight: bold;
        transition: background-color 0.3s ease;
    }
    .colormode_btn {
        padding: 10px 20px;
        border: none;
        border-radius: 24px;
        color: black;
        cursor: pointer;
        margin-right: 20px;
    }

    #darkmode_btn {
        background-color: black;
        color: #FFFFFF;
        transition: 0.3s ease;
    }
    #lightmode_btn {
        background-color: white;
        color: black;
        box-shadow: 0px 0px 10px rgba(0,0,0,0.5);
        transition: 0.3s ease;
    }
    #normalmode_btn {
        background-color: blue;
        color: white;
        transition: 0.3s ease;
    }
    #normalmode_btn:hover, #lightmode_btn:hover, #darkmode_btn:hover {
        background-color: #01377D;
        color: #FFFFFF;
    }
    #r_table td {
        padding: 1rem;
    }
    #r_table td label {
        font-weight: bold;
        font-size: 21px;
    }
    #r_table td input[type=text], #r_table td input[type=number] {
        border: none;
        border-bottom: 2px solid black;
        font-size: 18px;
        padding: 0.3rem;
    }
    #personal_info_table {
        background-color: #ccc;
        opacity: 0.5;
    }
    .personal_info_table {
        width: 100%;
    }
    .personal_info_table td {
        padding: 10px;
    }
    .personal_info_table td input, .personal_info_table td select {
        border: none;
        border-bottom: 2px solid black;
        padding: 10px;
        font-size: 21px;
        width: 100%;
        margin-top: 20px;
    }
    .personal_info_table .labels {
        color: gray;
    }
    .account_btns {
        padding: 0.5rem 1rem;
        border: none;
        background-color: blue;
        color: white;
        font-size: 18px;
        font-weight: bold;
        border-radius: 10px;
        cursor: pointer;
        transition: 0.3s ease;
    }
    .account_btns:hover {
        color: black;
        background-color: white;
        box-shadow: 0px 5px 10px rgba(0,0,0,0.5);
    }
    #saveBtn, #upload {
        transition: 0.3s ease;
    }
    #saveBtn:hover, #upload:hover {
        color: white;
        background-color: #01377D;
    }
    #edit_profile_btn {
        padding: 10px 20px;
        border: none;
        background-color: blue;
        color: white;
        font-size: 18px;
        font-weight: bold;
        border-radius: 5px;
        cursor: pointer;
        transition: 0.3s ease;
        margin: 20px 0;
    }
    #edit_profile_btn:hover {
        color: black;
        background-color: white;
        box-shadow: 0px 5px 10px rgba(0,0,0,0.5);
    }
    hr {width: 97.5%;margin: 0 auto;}
    .subtitle {padding: 2%; font-size: 2.8vh;}
</style>
<body class="bl-b8-portal">
    <div id='blackbg'>
    </div>
    <div id='center_image_div'>
        <button id='exbtn' onclick='exit_zoom()'> X </button>
        <img src='<?= bl_backend_e($location) ?>' id='profile_zoomed'>
    </div>
    <div class="headerDiv" style="box-shadow: 0px 5px 10px <?= $bshadow?>; background-color: <?= $heading?>; z-index: 12;">
        <img class="menuBtn" onclick="displayMenu()" src="<?= bl_ui_brand_url('logo') ?>">
        <h1 id="title">BlueLEARN</h1>
        <div style='text-align: right; width: inherit;'>
            <img src='<?= bl_backend_e($location) ?>' alt='Profile' class='profileBtn' onclick='showProfileOptions()'>
        </div>
    </div>
    <div class="mainContent" style="background-color: <?= $content?>;">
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
            <a href="" class="profileNav">
                <img src="../images/profile.png" alt="dashboard" class="image_icon account_set_icon">
                <p>Account Settings</p>
            </a>
            <button id="logoutbtn" onclick="window.location.href='create_new_password.php'">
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
        <div class="currentContent" id="current_c"><?php if(isset($_SESSION['bl_profile_notice'])): ?><p role="status" style="padding:1rem"><?= bl_backend_e($_SESSION['bl_profile_notice']) ?></p><?php unset($_SESSION['bl_profile_notice']); endif; ?>

            <h1 class="subtitle">Account Credentials</h1>

            <hr>

            <div style="display: flex;width: 100%; justify-content: center; align-items: center;">
                <!--This part is the profile image section-->
                <form action='teacher_account_settings.php' method='post' id='account_form' name='account_form' enctype='multipart/form-data' autocomplete>
<input type="hidden" name="csrf_token" value="<?= bl_backend_e(bl_auth_csrf()) ?>">
                <!--This part is to get the profile image in the table in phpmyadmin-->
                    <div id='img_profile'>
                        <p><img src="<?= bl_backend_e($location) ?>" width='250px' height='250px' id='profile_holder' onclick='zoom_image()' style="border: 2px solid <?= $img_border?>;"></p>
                    </div>
                    <table>
                        <tr style='line-height: 100px;'>
                            <td><input type='file' class='custom-file-input' id='custom-file-input' name='custom-file-input' accept='image/*'></td>
                            <td><input type='submit' name='upload' value='Upload' id='uploadfile'></td>
                        </tr>
                    </table>
                </form>
                <!--This part is the bgcolor btns div-->
                <div id="bgcolor_div">
                    <table id="r_table">
                        <tr>
                            <td>
                                <label for="full_name">Full Name: </label>
                            </td>
                            <td>
                                <input type="text" value="<?= bl_backend_e($lname) ?>, <?= bl_backend_e($fname) ?> <?= bl_backend_e($mname) ?>">
                            </td>
                            <td></td>
                        </tr>
                        <tr>
                            <td><label for="display_age">Age: </label></td>
                            <td><input type="number" value="<?= bl_backend_e($age) ?>" name="display_age" id="display_age"></td>
                            <td></td>
                        </tr>
                    </table>
                </div>
            </div>

            <hr>

            <h1 class="subtitle">Personal Information</h1>

            <hr>

            <div style="display: flex;width: 100%; justify-content: center;height: fit-content;">
                <form action='update_personal_info.php' method='post' id='personal_info_form' name='personal_info_form'>
<input type="hidden" name="csrf_token" value="<?= bl_backend_e(bl_auth_csrf()) ?>">
                    <table id='personal_info_table' class="personal_info_table">
                        <tr>
                            <td colspan="2">
                                <label for="fname" class='labels'>First Name: </label>
                                <input type='text' value='<?= bl_backend_e($fname) ?>' name='fname' id='fname' disabled>
                            </td>
                            <td colspan='2'>
                                <label for="mname" class='labels'>Middle Name: </label>
                                <input type='text' value='<?= bl_backend_e($mname) ?>' name='mname' id='mname' disabled>
                            </td>
                            <td colspan="2">
                                <label for="lname" class='labels'>Last Name: </label>
                                <input type='text' value='<?= bl_backend_e($lname) ?>' name='lname' id='lname' disabled>
                            </td>
                        </tr>
                        <tr>
                            <td colspan="2">
                                <label for="number" class='labels'>Number: </label>
                                <input type='text' value='<?= bl_backend_e($number) ?>' name='number' id='number' disabled>
                            </td>
                            <td colspan="2">
                                <label for="number" class='labels'>Birth Date: </label>
                                <input type='date' value='<?= bl_backend_e($birth_date)?>' name='birth_date' id='birth_date' disabled>
                            </td>
                            <td colspan="2">
                                <label for="role" class='labels'>Role: </label>
                                <input type="text" value="<?= bl_backend_e($role) ?>" name="role" id="role" readonly>
                            </td>
                        </tr>
                        <tr>
                            <td colspan="2">
                                <label for="age" class='labels'>Age: </label>
                                <input type="number" value="<?= bl_backend_e($age) ?>" name="age" disabled>
                            </td>
                            <td colspan="2">
                                <label for="gender" class='labels'>Gender: </label>
                                <select name="gender" id="gender" disabled>
                                    <option value="N/A" <?=($gender == '' || $gender == 'N/A') ? 'selected' : '' ?>>Select</option>
                                    <option value="Male" <?=($gender == 'Male') ? 'selected' : '' ?>>Male</option>
                                    <option value="Female" <?=($gender == 'Female') ? 'selected' : '' ?>>Female</option>
                                </select>
                            </td>
                            <td colspan="2"></td>
                        </tr>
                    </table>
                    <div style="line-height: 100px; display: flex; justify-content: right; flex-direction: column; gap: 20px;">
                        <button type="button" id="edit_profile_btn">Enable Edit</button>
                        <input type='submit' value='Save Changes' id='saveBtn' name='saveStudentInfo' disabled>
                    </div>
                </form>
            
            </div>

            <hr>

            <h1 class="subtitle">Account Settings</h1>

            <hr>

            <div style="display: flex;width: 100%; justify-content: center;height: fit-content;">
                <table style="width: 100%;" class="personal_info_table">
                    <tr>
                        <td colspan="2">
                            <label for="username" class='labels'>Username: </label>
                            <input type='text' value='<?= bl_backend_e($username) ?>' name='username' readonly disabled>
                        </td>
                        <td colspan="2">
                            <label for="email" class='labels'>Email: </label>
                            <input type='email' value='<?= bl_backend_e($email) ?>' name='email' readonly disabled>
                        </td>
                        <td colspan="2">
                            <label for="password" class='labels'>Password: </label>
                            <input type='password' value='' placeholder='Password hidden' readonly disabled>
                        </td>
                    </tr>
                    <tr>
                        <td colspan="2">
                            <label for="email" class='labels'>Created at: </label>
                            <input type='text' value='<?= $created_at?>' readonly disabled>
                        </td>
                        <td colspan="4"></td>
                    </tr>
                </table>
            </div>
        </div>
    </div>
    <script src="../js/account_settings.js"></script>
    <script>
        document.getElementById('edit_profile_btn').addEventListener('click', function(event) {
            event.preventDefault(); // Prevent form submission
            const fields = document.querySelectorAll('#personal_info_table input[disabled], #personal_info_table select[disabled]');
            const editBtn = document.getElementById("edit_profile_btn");
            const saveBtn = document.getElementById("saveBtn");
            fields.forEach(field => field.removeAttribute('disabled'));
            saveBtn.removeAttribute('disabled')
        });
    </script>
    <script>
        $(function() {
            const $personalInfoTable = $("#personal_info_table");
            const $editBtn = $("#edit_profile_btn");
            let isWhite = false;

            $editBtn.on('click', function() {
                if (!isWhite) {
                    $personalInfoTable.css({ backgroundColor: "#fff", opacity: "1" });
                    $editBtn.text("Disable Edit");
                    isWhite = true;
                } else {
                // Set it back to the original color or another color
                    $personalInfoTable.css({ backgroundColor: "#ccc", opacity: "0.5" }); // Example color
                    $editBtn.text("Enable Edit");
                    isWhite = false;
                }
            });
        });
    </script>
</body>
</html>