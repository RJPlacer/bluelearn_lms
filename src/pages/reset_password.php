<?php
require_once dirname(__DIR__).'/app/Support/Frontend.php';
require_once __DIR__ . '/auth_security.php';
bl_auth_session();
require __DIR__ . '/connection.php';
$errors = [];
$logo_location = bl_auth_logo($conn);
$role = 'teacher';
$state = bl_recovery_state($role);
if (!$state || empty($state['digest'])) { bl_auth_redirect('forgot_password.php'); }
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    bl_auth_check_csrf();
    $password = bl_auth_post('password');
    if (!bl_auth_password_valid($password, bl_auth_post('confirm_password'))) {
        $errors[] = 'Passwords must match, contain a letter and a digit, and be 8 to 72 bytes long.';
    } elseif (bl_recovery_finish($conn, $role, $password)) {
        bl_auth_redirect('teacher_login.php');
    } else { bl_auth_redirect('forgot_password.php'); }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="../css/index.css">
    <style>
        .container {
            display: flex;
            justify-content: center;
            margin-top: 200px;
        }
        #forgotForm {
            padding: 1rem;
            width: 400px;
        }
        .form-group {
            padding: 0.6rem 0;
        }
        .form-control {
            width: 100%;
            height: 40px;
            border-radius: 10px;
            font-size: 18px;
            padding-left: 10px;
        }
        .text-center {
            text-align: center;
            padding: 0.6rem 0;
        }
        .button {
            border: none;
            background-color: blue;
            color: white;
            padding-left: 0px;
            cursor: pointer;
        }
    </style>
<link rel="stylesheet" href="../css/visual-system.css"><script src="../js/visual-system.js" defer></script></head>
<body class="bl-v-recovery">
    <div id="header">
        <img src="<?= bl_ui_brand_url('logo') ?>" alt="logo no bg" id="logo">
        <h1 id="title">BlueLearn</h1>
        <div style="text-align: right; width: inherit; height: 50px; ">
            <span alt="Menu icon" onclick="displayNav()" id="menu_logo">&#9776;</span>
        </div>
    </div>
    <div id="menu">
        <a href="index.php" class="menu_icons_a">
            <img src="../images/home_icon.png" alt="Home_icon" class="icons">
            <span>Home</span>
        </a>
        <a href="about.php" class="menu_icons_a">
            <img src="../images/about_us_icon.png" alt="About_icon" class="icons">
            <span>About</span>
        </a>
        <a href="contact_us.php" class="menu_icons_a">
            <img src="../images/contact_us_icon.jpg" alt="Contact_icon" class="icons">
            <span>Contact</span>
        </a>
    </div>
    <div class="container">
        <div class="row">
            <div class="col-md-4 offset-md-4 form">
                <form action="" method="POST" onsubmit="checkPassword(event)">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(bl_auth_csrf(), ENT_QUOTES, 'UTF-8') ?>">
                    <h2 class="text-center">Reset Password</h2>
                    <p class="text-center">Enter a new password</p>
                    <?php
                    if (count($errors) > 0) {
                        echo '<div class="alert alert-danger text-center">';
                        foreach ($errors as $error) {
                            echo $error . '<br>';
                        }
                        echo '</div>';
                    }
                    ?>
                    <div class="form-group">
                        <input class="form-control" type="password" name="password" id="password" placeholder="New Password" required>
                    </div>
                    <div class="form-group">
                        <input class="form-control" type="password" name="confirm_password" id="confirm_password" placeholder="Confirm Password" required>
                    </div>
                    <div class="form-group">
                        <input class="form-control button" type="submit" name="reset_password" value="Reset Password">
                    </div>
                </form>
            </div>
        </div>
    </div>
</body>
<script>
    function checkPassword(event) {
        const c_password = document.getElementById("confirm_password").value;
        const password = document.getElementById("password").value;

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
    function displayNav() {
        var x = document.getElementById("menu");
        var y = document.getElementsByClassName("menu_icons_a");
        var z = document.getElementById("menu_logo");
        if (x.style.height === "117px") {
            for (let i=0; i<y.length; i++) {
                y[i].style.opacity = "0";
            }
            x.style.height = "0px";
            z.innerHTML = '&#9776;';
            //z.style.marginLeft = '0';
        } else {
            for (let i=0; i<y.length; i++) {
                y[i].style.opacity = "1";
            }                                
            x.style.height = "117px";
            //z.style.marginLeft = '10px';
            z.innerHTML = '&#10006;';
        }
    }
</script>
</html>
