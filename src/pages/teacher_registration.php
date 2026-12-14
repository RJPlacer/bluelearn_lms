<?php
require_once dirname(__DIR__).'/app/Support/Frontend.php';
require_once __DIR__ . '/registration_security.php';
bl_auth_session();
include("connection.php");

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
    <title>Sign-up Page</title>
    <link rel="stylesheet" href="../css/registration.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            background-image: url("../images/blue_computer_bg.jpg");
            background-size: cover;
            background-repeat: no-repeat;
            background-position: center;
        }
        .mainContent {
            z-index: 2;
            height: 100%;
        }
        .blackDiv {
            position: absolute;
            top: 0;
            left: 0;
            height: 100%;
            width: 100%;
            background-color: black;
            opacity: 0.6;
        }
        #uploadfile {
            width: 100%;
            background-color: #0056b3;
        }
        .custom-file-input::file-selector-button {
            padding: 10px 20px;
            color: white;
            background-color: #0056b3;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
            transition: background-color 0.3s ease;
        }

        .custom-file-input::file-selector-button:hover {
            background-color: #0056b3;
        }

        .dynamic_bg::file-selector-button {
            background-color: black;
        }
        #profile_holder {
            border: 2px solid #01377D;
            border-radius: 50%;
            cursor: pointer;
            transition: opacity 0.3s ease;
        }

        #profile_holder:hover {
            opacity: 0.7;
        }
        #center_image_div {
            display: none;
        }
        /* table ,tr ,td {
            border: 1px solid black;
        } */
        #profileDiv, #loginTable {
            width: 50%;
        }
        #black_imageDiv {
            display: none;
            background-color: black;
            opacity: 0.7;
            z-index: 3;
        }
        .personal_fields {
            font-size: 18px;
            border: none;
            border-bottom: 2px solid black;
            padding-left: 15px;
        }
        #username, #password, #email, #c_password, #select_role {
            width: 60%;
            height: 50px;
            margin-top: 10px;
            margin-bottom: 25px;
            border: none;
            border-bottom: 2px solid black;
            padding-left: 20px;
            font-size: 2vh;
        }
        .inside_mainContent {
            text-align: center;
        }
        .sub_title {
            padding: 1rem 0;
        }
        .age_field {
            width: 75px;
        }
        #gender {
            font-size: 18px;
            cursor: pointer;
            padding: 0.5rem 1rem;
            border: none;
        }
    </style>
<link rel="stylesheet" href="../css/b8-responsive.css">
</head>
<body class="bl-b8-auth bl-b8-registration">
    <div class="mainContent">
        <div class="header" onmouseover="blackBgHovering('blackBg')" onmouseout="blackBgLeave('blackBg')">
            <div style="display: flex;justify-content: center;align-items: center;">
                <img src="<?= bl_ui_brand_url('logo') ?>" alt="lms logo" class="lms_logo"><h1>For Teachers</h1>
            </div>
            <p style="text-align: center;padding: 20px;color: white;">Fill in this form to Create an Account.</p>
            <div id="blackBg">
                <a href="index.php" class="return_link"><h1 id="title">BlueLearn LMS</h1></a>
            </div>
        </div>
        <form method="post" id="loginForm" action="send_verification_code.php" onsubmit="checkPassword(event)">
<input type="hidden" name="csrf_token" value="<?= htmlspecialchars(bl_auth_csrf(), ENT_QUOTES, 'UTF-8') ?>">
<?php if (isset($_SESSION['bl_reg_notice'])) { echo '<p role="alert">' . bl_reg_html($_SESSION['bl_reg_notice']) . '</p>'; unset($_SESSION['bl_reg_notice']); } ?>
            <div class="inside_mainContent">
                <table style="margin: 0 auto" id="loginTable">
                    <tr>
                        <td colspan="4" style="text-align: left;">
                            <h3 class="sub_title">Personal Information</h3>
                        </td>
                    </tr>
                    <tr>
                        <td style="text-align: left;">
                            <input type="text" name="fname" id="fname" placeholder="First Name" required class="personal_fields">
                        </td>
                        <td>
                            <input type="text" name="mname" id="mname" placeholder="Middle Name" required class="personal_fields">
                        </td>
                        <td colspan="2">
                            <input type="text" name="lname" id="lname" placeholder="Last Name" required class="personal_fields">
                        </td>
                    </tr>
                    <tr>
                        <td style="display: flex;">
                            <input type="number" name="age" id="age" placeholder="Age" required class="personal_fields age_field">
                            <label for="gender" style="font-weight: bold;padding: 0.5rem 1rem;font-size: 18px;">Sex: </label>
                            <select name="gender" id="gender">
                                <option value="N/A">Select</option>
                                <option value="Male">Male</option>
                                <option value="Female">Female</option>
                            </select>
                        </td>
                        <td>
                            <input type="date" name="birth_date" id="birth_date" class="personal_fields" required>
                        </td>
                        <td>
                            <!-- This dont allow spacing pattern="^\+?[1-9]\d{1,14}$" -->
                            <input type="tel" id="phone" name="phone" pattern="^\+?[1-9]\d{0,2}(?:\s\d+)+$" placeholder="+63 917 123 4567" required class="personal_fields">
                        </td>
                    </tr>
                    <tr>
                        <td colspan="4" style="height: 30px;"><hr></td>
                    </tr>
                    <tr>
                        <td colspan="4" style="text-align: left;">
                            <h3 class="sub_title">Account Information</h3>
                        </td>
                    </tr>
                    <tr>                
                        <td colspan="2" style="text-align: left;">    
                            <label for="username">Username: (Required) <span style="color: red;">*</span></label><br>
                            <input type="text" name="username" id="username" placeholder="Create your Username" required>
                        </td>
                        <!--This part is to get the profile image in the table in phpmyadmin-->
                        <td colspan="2" rowspan="2">
                            <div id='img_profile'>
                                <p><img src="../images/profile.webp" width='250px' height='250px' id='profile_holder' onclick='zoom_image()' style="border: 2px solid black"></p>
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <td colspan="2" style="text-align: left;">
                            <label for="email">Email: (Required) <span style="color: red;">*</span></label><br>
                            <input type="email" name="email" id="email" placeholder="Enter your Email" required>
                        </td>
                    </tr>
                    <tr>
                        <td colspan="2" style="text-align: left;">
                            <label for="password">Password: (Required) <span style="color: red;">*</span></label><br>
                            <input type="password" name="password" id="password" placeholder="Create your password" required>
                        </td>
                        <td colspan="2">
                            <span>Profile image can be added later.</span>
                        </td>
                    </tr>
                    <tr>
                        <td colspan="2" style="text-align: left;">
                            <label for="c_password">Confirm password: (Required) <span style="color: red;">*</span></label><br>
                            <input type="password" name="c_password" id="c_password" placeholder="Confirm your password" required>
                        </td>
                        <td style="text-align: center;" colspan="2">
                            <input type="checkbox" onclick="togglePass(this)"><label for="show" style="margin-left: 10px;">Show password.</label>
                        </td>
                    </tr>
                    <tr style="display: none;">
                        <td colspan="2" style="text-align: left;">
                            <p>Role:</p>
                            <div style="text-align: left;">
                                <input type="hidden" name="select_role" id="select_role" value="teacher"><span>Teacher</span>
                            </div>
                        </td>
                    </tr>
                </table>
            </div>
            <table style="width: 100%;">
                <tr style="text-align: center;">
                    <td><input type="button" value="Cancel" onclick="window.location.href = 'teacher_login.php'"></td>
                    <td><input type="submit" value="Register account >>" name="register" id="register"></td>
                </tr>
            </table>
        </form>
<p><a href="verify_email.php">Already registered? Verify email or request a new code.</a></p>
        <!-- This div appears when the image is clicked -->
        <div id='black_imageDiv'>
        </div>
        <div id='center_image_div'>
            <button id='exbtn' onclick='exit_zoom()'> X </button>
            <!-- <img src='$location' id='profile_zoomed'> -->
        </div>
    </div>
    <!-- This div is the black transparent background -->
    <div class="blackDiv"></div>
    <script>
        function zoom_image() {
            document.getElementById('black_imageDiv').style.display = 'block';
            document.getElementById('profile_zoomed').style.display = 'block';
            document.getElementById('center_image_div').style.display = 'flex';
        }

        function exit_zoom() {
            document.getElementById('black_imageDiv').style.display = 'none';
            document.getElementById('profile_zoomed').style.display = 'none';
            document.getElementById('center_image_div').style.display = 'none';
        }
        function togglePass(cb) {
            let x = document.getElementById("password");
            let y = document.getElementById("c_password");
            if (cb.checked) {
                x.type = "text";
                y.type = "text";
            } else {
                x.type = "password";
                y.type = "password";
            }
        }
        function blackBgHovering(tagname) {
            x = document.getElementById(tagname);
            x.style.opacity = "1";
        }
        function blackBgLeave(tagname) {
            x = document.getElementById(tagname);
            x.style.opacity = "0";
        }
        document.getElementById('custom-file-input')?.addEventListener('change', function () {
        const file = this.files[0];
        if (file) {
            const reader = new FileReader();
            reader.onload = function (event) {
            const img = document.getElementById('profile_holder');
            img.src = event.target.result; // Set the image source to the file data
            img.style.display = 'block'; // Make the image visible
            };
            reader.readAsDataURL(file); // Read the file as a data URL
        }
        });
        function validateGender() {
            var gender = document.getElementById('gender').value; // Get selected gender
            if (gender === "Select") {
                alert("Please select your Sex before signing in.");
                return false; // Prevent form submission
            }
            return true; // Allow form submission
        }
        function checkPassword(event) {
            // Get form1 and form2 data
            const c_password = document.getElementById("c_password").value;
            const username = document.getElementById("username").value;
            const email = document.getElementById("email").value;
            const password = document.getElementById("password").value;

            if (!validateGender()) {
                event.preventDefault();
                return false;
            }

            // Check if username is empty
            if (!username) {
                alert("Username is required");
                event.preventDefault();
                return false;
            }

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
            let z = document.getElementById("loginForm");
            // let a = document.getElementById("account_form");
            if (password !== c_password) {
                window.alert("Password did not Match.");
                event.preventDefault();
                return false;
            } else {
                z.submit();
            }
        }
    </script>
</body>
</html>