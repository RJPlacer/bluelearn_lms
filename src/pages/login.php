<?php
require_once dirname(__DIR__).'/app/Support/Frontend.php';
require_once __DIR__ . '/auth_security.php';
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
    <title>Login Page</title>
    <link rel="stylesheet" href="../css/login.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Miniver&family=Poppins:ital,wght@0,400;0,600;0,700;1,400;1,500&family=Roboto:ital,wght@0,100..900;1,100..900&display=swap" rel="stylesheet">
    <script src="https://kit.fontawesome.com/7b5f352106.js" crossorigin="anonymous"></script>
<link rel="stylesheet" href="../css/b8-responsive.css">
</head>
<body class="bl-b8-auth">
    <div class="mainContent">
        <div class="header" onmouseover="blackBgHovering('blackBg')" onmouseout="blackBgLeave('blackBg')">
            <div style="width: 100%;display: flex;justify-content: center;align-items: center;">
                <img src="<?= bl_ui_brand_url('logo') ?>" alt="lms logo" class="lms_logo">
                <h1>Login Page</h1>
            </div>
            <p style="text-align: center;padding: 20px;color: white;">Fill in this form to Login your Account.</p>
            <div id="blackBg">
                <a href="index.php" class="return_link"><h1 id="title">BlueLearn LMS</h1></a>
            </div>
        </div>
        <div class="loginContent">
            <h3>Login your account.</h3>
            <form action="checkAccount.php" method="POST" onsubmit="preventLogin(event)" id="loginForm">
<input type="hidden" name="csrf_token" value="<?= htmlspecialchars(bl_auth_csrf(), ENT_QUOTES, 'UTF-8') ?>">
<input type="hidden" name="portal" value="student">
<?php if (isset($_SESSION['bl_login_notice'])) { echo '<p role="alert">' . htmlspecialchars($_SESSION['bl_login_notice'], ENT_QUOTES, 'UTF-8') . '</p>'; unset($_SESSION['bl_login_notice']); } ?>
                <table style="margin: 0 auto" id="loginTable">
                    <tr>
                        <td colspan="2"><input type="text" name="username" id="username" placeholder="Enter your username" required></td>
                    </tr>
                    <tr>
                        <td colspan="2"><input type="password" name="password" id="password" placeholder="Enter your password" required></td>
                    </tr>
                    <tr>
                        <td style="text-align: right;" colspan="2">
                            <input type="checkbox" onclick="togglePass(this)"><label for="show" style="margin-left: 10px;">Show password.</label>
                        </td>
                    </tr>
                    <tr>
                        <td style="text-align: left; padding-right: 5%;"><input type="button" value="Sign-up" id="signupBtn" onclick="window.location.href = 'registration.php'"></td>
                        <td style="text-align: right; padding-left: 5%;"><input type="submit" value="Proceed" id="loginBtn"></td>
                    </tr>
                    <tr>
                        <td colspan="2" style="text-align: center; line-height: 100px;"><label for="register">Forgot your password? <a href="student_forgot_password.php" id="registerLink">Click here</a>.</label></td>
                    </tr>
                </table>
            </form>
        </div>
    </div>
    <div class="blackDiv"></div>
    <script>
        function togglePass(cb) {
            let x = document.getElementById("password");
            if (cb.checked) {
                x.type = "text";
            } else {
                x.type = "password";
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
    </script>
</body>
</html>