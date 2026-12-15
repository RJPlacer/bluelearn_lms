<?php
require_once dirname(__DIR__).'/app/Support/Frontend.php';
require_once __DIR__ . '/auth_security.php';
bl_auth_session();
require __DIR__ . '/connection.php';
$errors = [];
$logo_location = bl_auth_logo($conn);
$role = 'student';
if (!bl_recovery_state($role)) { bl_auth_redirect('student_forgot_password.php'); }
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    bl_auth_check_csrf();
    if (bl_recovery_verify($conn, $role, trim(bl_auth_post('otp')))) { bl_auth_redirect('student_reset_password.php'); }
    $errors[] = 'Invalid or expired reset code. Request a new code if needed.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify reset code</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="../css/index.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Miniver&family=Poppins:ital,wght@0,400;0,600;0,700;1,400;1,500&family=Roboto:ital,wght@0,100..900;1,100..900&display=swap" rel="stylesheet">
    <script src="https://kit.fontawesome.com/7b5f352106.js" crossorigin="anonymous"></script>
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
        <h1 id="title">BlueLEARN</h1>
        <div class="container-navs">
            <a href="index.php" class="menu_icons_a"><i class="fa-solid fa-house"></i> HOME</a>
            <a href="about.php" class="menu_icons_a"><i class="fa-solid fa-circle-exclamation"></i> ABOUT</a>
            <a href="contact_us.php" class="menu_icons_a"><i class="fa-solid fa-circle-user"></i> CONTACT</a>
        </div>
    </div>
    <div class="container">
        <div class="row">
            <div class="col-md-4 offset-md-4 form">
                <form action="" method="POST">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(bl_auth_csrf(), ENT_QUOTES, 'UTF-8') ?>">
                    <h2 class="text-center">Verify reset code</h2>
                    <p class="text-center">If the account details match, a reset code will be emailed. Paste it here within 15 minutes.</p>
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
                        <input class="form-control" type="text" name="otp" placeholder="Paste reset code" maxlength="64" autocomplete="off" required>
                    </div>
                    <div class="form-group">
                        <input class="form-control button" type="submit" name="verify_otp" value="Verify">
                    </div>
                </form>
                <p><a href="student_forgot_password.php">Request a new code</a></p>
            </div>
        </div>
    </div>
<script>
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
</body>
</html>
