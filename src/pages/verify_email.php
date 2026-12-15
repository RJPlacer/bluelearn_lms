<?php
require_once __DIR__ . '/registration_security.php';
bl_auth_session();
require __DIR__ . '/connection.php';
$notice = $_SESSION['bl_reg_verify_notice'] ?? ''; unset($_SESSION['bl_reg_verify_notice']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    bl_auth_check_csrf();
    $username = trim(bl_auth_post('username')); $email = trim(bl_auth_post('email'));
    if (bl_auth_post('action') === 'resend') {
        bl_reg_resend($conn, $username, $email);
        $notice = 'If an unverified account matches, a code will be sent when eligible. Check your inbox or spam folder.';
    } elseif (bl_auth_post('action') === 'verify') {
        $code = trim(bl_auth_post('verification_code'));
        if (bl_reg_verify($conn, $username, $email, $code)) {
            session_regenerate_id(true); unset($_SESSION['bl_auth_csrf']);
            $_SESSION['bl_reg_verify_notice'] = 'Email verified. You can now sign in.';
            bl_auth_redirect('verify_email.php');
        }
        $notice = 'Invalid or expired verification code. Check your details or request a new code.';
    } else { http_response_code(400); exit('Invalid action.'); }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify Account</title>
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
        #logo {height: 50px;}
        #title {
            margin-left: 0.5rem;
            font-variant: small-caps;
            font-size: 24px;
            letter-spacing: 1px;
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
        .content {
            position: relative;
            text-align: center;
            line-height: 50px;
            margin-top: 100px;
        }
        #verification_code {
            height: 50px;
            font-size: 27px;
            padding: 5px;
            font-weight: bold;
            border: none;
            border-bottom: 3px solid black;
            width: 400px;
        }
        #submit_code {
            color: white;
            padding: 10px;
            width: 300px;
            font-size: 18px;
            background-color: #134B70;
            border: none;
            border-radius: 10px;
            transition: 0.5s ease;
            margin-top: 25px;
            cursor: pointer;
        }
        #submit_code:hover {
            background-color: white;
            box-shadow: 0px 0px 10px rgba(0, 0, 0, 0.5);
            color: black;
        }
        .footer {
            position: absolute;
            left: 0;
            bottom: 0;
            background-color: #201E43;
            text-align: center;
            width: 100%;
            color: #fff;
            padding: 1rem;
        }
    </style>
<link rel="stylesheet" href="../css/visual-system.css"><script src="../js/visual-system.js" defer></script></head>
<body class="bl-v-recovery">
    <div id="header">
        <img src="branding_image.php?kind=logo" alt="logo no bg" id="logo">
        <h1 id="title">BlueLEARN</h1>
        <div class="container-navs">
            <a href="index.php" class="menu_icons_a"><i class="fa-solid fa-house"></i> HOME</a>
            <a href="about.php" class="menu_icons_a"><i class="fa-solid fa-circle-exclamation"></i> ABOUT</a>
            <a href="contact_us.php" class="menu_icons_a"><i class="fa-solid fa-circle-user"></i> CONTACT</a>
        </div>
    </div>
    <div class="content">
        <form action="verify_email.php" method="post">
            <h1>Email Verification</h1>
            <?php if ($notice !== ''): ?><p role="status"><?= bl_reg_html($notice) ?></p><?php endif; ?>
            <p>Enter your registered username, email and verification code.</p>
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(bl_auth_csrf(), ENT_QUOTES, 'UTF-8') ?>">
            <label>Username <input name="username" maxlength="50" autocomplete="username" required></label><br>
            <label>Email <input type="email" name="email" maxlength="50" autocomplete="email" required></label><br>
            <label>Code <input type="text" name="verification_code" maxlength="64" autocomplete="off"></label><br>
            <button type="submit" name="action" value="verify">Verify</button>
            <button type="submit" name="action" value="resend">Request new code</button>
            <p><a href="login.php">Student login</a> | <a href="teacher_login.php">Teacher login</a></p>
        </form>
    </div>
    <div class="footer">
        <p>&copy; 2024 BlueLearn. All rights reserved.</p>
    </div>
</body>
<script>
    function displayNav() {
        var x = document.getElementById("menu");
        var y = document.getElementsByClassName("menu_nav");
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