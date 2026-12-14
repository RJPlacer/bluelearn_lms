<?php
require_once dirname(__DIR__).'/app/Support/Frontend.php';
require_once __DIR__.'/backend_review.php';
    include("../../config/connection.php");

    // Fetch logo from the database
    $logo_location = null;
    $logo_result = mysqli_query($conn, "SELECT * FROM lms_logo");

    if ($logo_result && mysqli_num_rows($logo_result) > 0) {
        $row = mysqli_fetch_assoc($logo_result);
        $root_directory = "../";
        $logo_location = preg_match('~^\.\./\.\./uploads/branding/[a-f0-9]{48}\.png$~D',(string)$row['file_path']) ? $row['file_path'] : $root_directory . $row['file_path'];
    } else {
        echo "<script>alert('Logo not found!');</script>";
    }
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
        <img src="<?= bl_ui_brand_url('logo') ?>" alt="logo no bg" id="logo">
        <h1 id="title">BlueLEARN</h1>
        <div class="container-navs">
            <a href="index.php" class="menu_icons_a"><i class="fa-solid fa-house"></i> HOME</a>
            <a href="about.php" class="menu_icons_a"><i class="fa-solid fa-circle-exclamation"></i> ABOUT</a>
            <a href="contact_us.php" class="menu_icons_a"><i class="fa-solid fa-circle-user"></i> CONTACT</a>
        </div>
    </div>
    <div style="position: relative; top: 85px; left: 0; text-align: center; background-color: #fff; padding-bottom: 20px;">
        <h1 style="color: gray; font-weight: 500;">Welcome to <span style="color: blue; font-weight: bold; padding: 0 10px;">BlueLEARN</span> !</h1>
    </div>
    <div class="slideshow-container">
        <?php
            $get_image = mysqli_query($conn, "SELECT * FROM slideshow");
            $dots = 0;
            $index = 1;
        ?>
        <?php while ($images = $get_image->fetch_assoc()) {?>
            <div class='mySlides fade'>
                <img src="<?= bl_ui_brand_url('slide',(int)$images['id']) ?>">
            </div>
        <?php $dots++; } if($dots===0): $dots=1; ?>
            <div class="mySlides fade"><img src="../images/welcome_image.png" alt="Welcome to BlueLearn"></div>
        <?php endif; ?>
        <div style='text-align:center'>
            <?php for($i = 0; $i < $dots; $i++) {?>
                <span class="dot" onclick="currentSlide(<?=$index?>)"></span>
            <?php $index++; } ?>
        </div>
    </div>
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
    
    <script>
        let slideIndex = 1;
        showSlides();

        function currentSlide(index) {
            slideIndex = index;
            showSlides();
        }

        function showSlides() {
            let slides = document.getElementsByClassName("mySlides");
            let dots = document.getElementsByClassName("dot");
            if (!slides.length || !dots.length) return;

            for (let i = 0; i < slides.length; i++) {
                slides[i].style.display = "none";
            }

            if (slideIndex > slides.length) {
                slideIndex = 1;
            }

            slides[slideIndex - 1].style.display = "block";
            for (let i = 0; i < dots.length; i++) {
                dots[i].classList.remove("active");
            }
            dots[slideIndex - 1].classList.add("active");

            slideIndex++; // Increment AFTER showing
        }


        setInterval(() => {
            showSlides();
        }, 3000); // Change slide every 3 seconds
        
    </script>
</body>
</html>