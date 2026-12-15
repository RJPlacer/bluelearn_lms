<?php
require_once dirname(__DIR__).'/app/Support/Frontend.php';
require_once __DIR__ . '/auth_security.php';
bl_auth_session();
require __DIR__ . '/connection.php';
$errors = [];
$logo_location = bl_auth_logo($conn);
$role = 'student';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    bl_auth_check_csrf();
    bl_recovery_request($conn, $role, trim(bl_auth_post('username')), trim(bl_auth_post('email')));
    bl_auth_redirect('student_rst_pass.php');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Miniver&family=Poppins:ital,wght@0,400;0,600;0,700;1,400;1,500&family=Roboto:ital,wght@0,100..900;1,100..900&display=swap" rel="stylesheet">
    <script src="https://kit.fontawesome.com/7b5f352106.js" crossorigin="anonymous"></script>
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: "Poppins", sans-serif;
            /* outline: 1px solid red; */
        }
        #header {/*#3A1078*,#508C9B*/
            background-color: #134B70;
            color: white;
            width: 100%;
            height: 75px;
            box-shadow: 0 0 10px 0 rgba(0, 0, 0, 0.5);
            position: fixed;
            top: 0;
            left: 0;
            display: flex;
            align-items: center;
            padding: 1rem;
            z-index: 999;
        }
        #title {
            margin-left: 0.5rem;
            font-variant: small-caps;
            font-size: 24px;
            letter-spacing: 1px;
        }
        #logo {
            height: 50px;
        }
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
        .container-navs {
            display: flex;
            align-items: center;
            justify-content: right;
            padding-right: 20px;
            width: 100%;
            gap: 20px;
        }
        .container-navs a {
            display: flex;
            align-items: baseline;
            gap: 10px;
            padding-right: 10px;
            color: #fff;
            text-decoration: none;
            font-size: 14px;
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
                <!-- Forgot Password Form -->
                <form action="" method="POST" id="forgotForm">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(bl_auth_csrf(), ENT_QUOTES, 'UTF-8') ?>">
                    <h1 class="text-center">Forgot Password</h1>
                    <p class="text-center">Enter your username and email address</p>
                    <?php if (!empty($errors)) { echo '<div class="alert alert-danger text-center">'.implode('<br>', $errors).'</div>'; } ?>
                    <div class="form-group">
                        <input class="form-control" type="text" name="username" placeholder="Username" maxlength="50" required><br>
                        <input class="form-control" type="email" name="email" placeholder="Enter email address" required>
                    </div>
                    <div class="form-group">
                        <input class="form-control button" type="submit" name="check-email" value="Continue">
                    </div>
                </form>
            </div>
        </div>
    </div>
</body>
</html>
