<?php
require_once dirname(__DIR__).'/app/Support/Frontend.php';
require_once __DIR__.'/backend_review.php';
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
    <title>Contact Us | BlueLearn</title>
    <link rel="stylesheet" href="../css/contact_us.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Miniver&family=Poppins:ital,wght@0,400;0,600;0,700;1,400;1,500&family=Roboto:ital,wght@0,100..900;1,100..900&display=swap" rel="stylesheet">
    <script src="https://kit.fontawesome.com/7b5f352106.js" crossorigin="anonymous"></script>
    <style>
        .logos {
            height: 50px;
        }
        .social-media-container {
            width: fit-content;
            margin: 0 auto;
        }
    </style>
<link rel="stylesheet" href="../css/b8-responsive.css">
</head>
<body class="bl-b8-public">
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
        <h1>Contact Us</h1>
        <p>If you have any questions, feedback, or require assistance, please fill out the form below or reach us via our social media channels.</p>

        <form action="#" method="POST">
            <div class="form-group">
                <label for="name">Your Name:</label>
                <input type="text" id="name" name="name" placeholder="Enter your full name" required>
            </div>

            <div class="form-group">
                <label for="email">Your Email:</label>
                <input type="email" id="email" name="email" placeholder="Enter your email address" required>
            </div>

            <div class="form-group">
                <label for="message">Your Message:</label>
                <textarea id="message" name="message" placeholder="Write your message here" required></textarea>
            </div>

            <button type="submit">Send Message</button>
        </form>
        <div class="social-media-container">
            <h3 style="text-align: center; margin-top: 1.2rem;">Connect with us:</h3>
            <div class="social-media">
                <img src="../images/fb_logo.png" alt="Facebook logo" class="logos">
                <a href="#">Facebook</a>
                <img src="../images/youtube_logo.png" alt="Youtube logo" class="logos">
                <a href="#">Youtube</a>
                <img src="../images/twitter_logo.webp" alt="Twitter logo" class="logos">
                <a href="#">Twitter</a>
            </div>
        </div>
    </div>

    <footer>
        <p>&copy; 2024 BlueLearn. All Rights Reserved.</p>
    </footer>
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
