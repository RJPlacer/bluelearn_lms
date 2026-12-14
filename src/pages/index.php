<?php
require_once dirname(__DIR__).'/app/Support/Frontend.php';
require_once __DIR__.'/backend_review.php';
require __DIR__.'/connection.php';

$slides = $conn->query('SELECT id, title, description FROM slideshow ORDER BY id')->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BlueLearn</title>
    <link rel="stylesheet" href="../css/index.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Miniver&family=Poppins:ital,wght@0,400;0,600;0,700;1,400;1,500&family=Roboto:ital,wght@0,100..900;1,100..900&display=swap" rel="stylesheet">
    <script src="https://kit.fontawesome.com/7b5f352106.js" crossorigin="anonymous"></script>
<link rel="stylesheet" href="../css/b8-responsive.css">
</head>
<body class="bl-b8-public bl-b8-index">
    <div id="header">
        <img src="<?= bl_ui_brand_url('logo') ?>" alt="" id="logo">
        <h1 id="title">BlueLEARN</h1>
        <div class="container-navs">
            <a href="index.php" class="menu_icons_a"><i class="fa-solid fa-house"></i> HOME</a>
            <a href="about.php" class="menu_icons_a"><i class="fa-solid fa-circle-exclamation"></i> ABOUT</a>
            <a href="contact_us.php" class="menu_icons_a"><i class="fa-solid fa-circle-user"></i> CONTACT</a>
        </div>
    </div>
    <div class="home-welcome">
        <h1 style="color: gray; font-weight: 500;">Welcome to <span style="color: blue; font-weight: bold; padding: 0 10px;">BlueLEARN</span> !</h1>
    </div>
    <section class="slideshow-container" aria-label="School announcements" data-slideshow>
        <?php foreach ($slides as $index => $slide): ?>
            <div class="mySlides fade"<?= $index === 0 ? '' : ' hidden' ?>>
                <img src="<?= bl_ui_brand_url('slide', (int) $slide['id']) ?>" alt="<?= bl_backend_e(trim($slide['title'].' '.$slide['description']) ?: 'School announcement') ?>">
            </div>
        <?php endforeach; ?>
        <?php if (!$slides): ?>
            <div class="mySlides"><img src="../images/welcome_image.png" alt="Welcome to BlueLearn"></div>
        <?php endif; ?>
        <?php if (count($slides) > 1): ?>
            <div class="slideshow-controls" data-slideshow-controls hidden>
                <button class="slideshow-toggle" type="button" data-slideshow-toggle>Pause slideshow</button>
                <?php foreach ($slides as $index => $slide): ?>
                    <button class="dot" type="button" aria-label="Show slide <?= $index + 1 ?>"<?= $index === 0 ? ' aria-current="true"' : '' ?>></button>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
    <div class="section">
        <div>
            <h2 style="color: blue;">Create & Login <span style="font-weight: normal; color: black;">your student account now!</span></h2>
        </div>
        <div class="login-create-acc-div">
            <div class="leftDiv">
                <img src="../images/student_image_2.jpg" class="student-pic" alt="Girl Student With Books">
            </div>
            <div class="rightDiv">
                <p>"Log in now and unlock a world of learning!" <br> Access your courses, engage with peers, and <br> track your progress. Your educational journey awaits!"</p>
                <button id="student_login_btn" onclick="window.location.href = 'login.php'">Login</button>
                <button id="student_sign-up_btn" onclick="window.location.href = 'registration.php'">Sign-up</button>
            </div>
        </div>
    </div>
    <div class="footer">
        <p>&copy; 2024 BlueLearn. All rights reserved.</p>
    </div>
    
    <script src="../js/home-slideshow.js" defer></script>
</body>
</html>
