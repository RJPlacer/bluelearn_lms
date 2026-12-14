<?php
require_once dirname(__DIR__).'/app/Support/Frontend.php';
require_once __DIR__.'/backend_review.php';
    include("../../config/connection.php");

    $result = mysqli_query($conn, "SELECT * FROM lms_logo");

    if (mysqli_num_rows($result) == 0) {
        echo "<script>";
        echo "window.alert('Logo not found!');";
        echo "</script>";
    } else {
        $root_directory = '../';
        $row = mysqli_fetch_assoc($result);
        $logo_location = preg_match('~^\.\./\.\./uploads/branding/[a-f0-9]{48}\.png$~D',(string)$row['file_path']) ? $row['file_path'] : $root_directory . $row['file_path'];
    }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Us | BlueLearn</title>
    <link rel="stylesheet" href="../css/about.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,wght@0,500;0,600;1,500;1,600&family=Miniver&family=Poppins:ital,wght@0,400;0,600;0,700;1,400;1,500&family=Roboto:ital,wght@0,100..900;1,100..900&display=swap" rel="stylesheet">
    <script src="https://kit.fontawesome.com/7b5f352106.js" crossorigin="anonymous"></script>
<link rel="stylesheet" href="../css/b8-responsive.css">
</head>
<body class="bl-b8-public">
    <div id="header">
        <img src="<?= bl_ui_brand_url('logo') ?>" alt="logo no bg" id="logo">
        <h1 id="title">BlueLEARN</h1>
        <span id="menu_logo" onclick="displayNav()">&#9776;</span>
        <div class="container-navs" id="menu">
            <a href="index.php" class="menu_icons_a"><i class="fa-solid fa-house"></i> HOME</a>
            <a href="about.php" class="menu_icons_a"><i class="fa-solid fa-circle-exclamation"></i> ABOUT</a>
            <a href="contact_us.php" class="menu_icons_a"><i class="fa-solid fa-circle-user"></i> CONTACT</a>
        </div>
    </div>
    <div class="container">
        <div class="headerImage">
            <span class="eyebrow">Our Story</span>
            <h1>About Us</h1>
        </div>
        <div class="content">
            <p>Welcome to <strong>BlueLearn</strong>, your trusted partner in the journey of learning and personal growth. <i>" Our mission is to empower learners by providing a dynamic and innovative platform that bridges the gap between education and real-world applications. "</i></p>

            <div class="bridge-divider" aria-hidden="true">
                <svg viewBox="0 0 220 60" xmlns="http://www.w3.org/2000/svg">
                    <line x1="10" y1="46" x2="210" y2="46"></line>
                    <path d="M40,46 C40,16 180,16 180,46"></path>
                    <line x1="70" y1="46" x2="70" y2="30"></line>
                    <line x1="110" y1="46" x2="110" y2="22"></line>
                    <line x1="150" y1="46" x2="150" y2="30"></line>
                    <circle cx="110" cy="22" r="4"></circle>
                </svg>
            </div>

            <p>At BlueLearn, we believe in creating a vibrant learning environment where <b>students</b>, <b>educators</b>, and <b>professionals</b> come together to share knowledge, collaborate, and grow. Our platform is designed to cater to a wide range of learning needs, offering resources, tools, and support to help you achieve your goals.</p>

            <p>Whether you are a student striving for academic excellence, a professional seeking to upgrade your skills, or an educator passionate about teaching, BlueLearn is here to support you every step of the way.</p>

            <p>Join us as we shape the future of learning, one step at a time.</p>
        </div>
    </div>
    <div class="footer">
        <p>&copy; 2024 BlueLearn. All rights reserved.</p>
    </div>
    <script>
        function displayNav() {
            var menu = document.getElementById("menu");
            var toggle = document.getElementById("menu_logo");
            var isOpen = menu.classList.toggle("is-open");
            toggle.innerHTML = isOpen ? '&#10006;' : '&#9776;';
        }
    </script>
</body>
</html>
