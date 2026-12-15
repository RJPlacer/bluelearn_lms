<?php
require_once dirname(__DIR__).'/app/Support/Frontend.php';
require_once __DIR__ . '/auth_security.php';
bl_auth_session();
bl_auth_session();
include("connection.php");
bl_session_guard($conn, 'teacher');

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Learning Management</title>
    <link rel="stylesheet" href="../css/home.css">
    <style>
        .categories_box {
            display: grid;
            grid-template-columns: auto auto auto auto auto;
            padding: 1rem;
            column-gap: 1rem;
            row-gap: 1rem;
            width: fit-content;
            margin:0 auto;
        }
        .categories_box .box {
            height: 200px;
            width: 250px;
            border-radius: 15px;
            background-color: blue;
            display: flex;
            justify-content: center;
            align-items: center;
            color: white;
            transition: 0.3s ease;
            cursor: pointer;
            text-decoration: none;
        }
        .categories_box .box:hover {
            background-color: white;
            color: black;
            box-shadow: 0px 5px 10px rgba(0,0,0,0.5);
        }
    </style>
<link rel="stylesheet" href="../css/b8-responsive.css">
<script src="../js/b8-accessibility.js" defer></script>
<link rel="stylesheet" href="../css/visual-system.css"><script src="../js/visual-system.js" defer></script></head>
<?php include("get_normalmode_colors.php"); include("getUserProfile.php"); include("getUsers.php");?>
<body id="homebody" class="bl-b8-portal">
    <div class="headerDiv" style="box-shadow: 0px 5px 10px <?= $bshadow?>; background-color: <?= $heading?>;">
        <img class="menuBtn" onclick="displayMenu()" src="<?= bl_ui_brand_url('logo') ?>">
        <h1>BlueLearn</h1>
        <div style='text-align: right; width: inherit;'>
            <img src='<?= $location?>' alt='Profile' class='profileBtn' onclick="showProfileOptions()">
        </div>
    </div>
    <div class="mainContent">
        <!--The class menuNav is for the opacity disappearing in script-->
        <?php require_once dirname(__DIR__).'/app/Views/PortalChrome.php'; ?><div class="menuDiv" id="menuDivID" style="--bl-v-nav-bg:<?= bl_visual_color($left_menu_bg ?? $sidenav ?? null, '#103950') ?>;--bl-v-nav-text:<?= bl_visual_color($font_color ?? null, '#ffffff') ?>;"><?php bl_visual_nav('teacher','view_students.php',true); ?></div>
        <div id="profileDivID" style="--bl-v-profile-text:<?= bl_visual_color($right_font_color ?? null, '#172b3d') ?>;"><?php bl_visual_account_menu('teacher'); ?></div>
        <div class="currentContent" id="current_c">
<?php require_once __DIR__.'/backend_security.php'; $bl_directory=bl_backend_directory($conn,bl_auth_id('teacher')); ?>
<section style="padding:1rem"><h2>Students in your courses</h2><p>Only enrollments in courses you own are shown.</p>
<?php if(!$bl_directory): ?><p>No enrolled students.</p><?php else: ?><table style="width:100%;text-align:left"><thead><tr><th>Student</th><th>Course</th><th>Action</th></tr></thead><tbody><?php foreach($bl_directory as $bl_entry): ?><tr><td><?= bl_backend_e($bl_entry['username']) ?></td><td><?= bl_backend_e($bl_entry['course_name']) ?></td><td><a href="grading_system.php?chosen_id=<?= (int)$bl_entry['id'] ?>&amp;chosen_course=<?= (int)$bl_entry['course_id'] ?>">View grades</a></td></tr><?php endforeach; ?></tbody></table><?php endif; ?></section>
        </div>
    </div>
    <div id="blurDiv"></div>
    <script src="../js/account_settings.js"></script>
</body>
</html>