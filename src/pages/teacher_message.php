<?php
require_once __DIR__ . '/message_security.php';
bl_auth_session();
require __DIR__ . '/connection.php';
$me=bl_session_guard($conn,'teacher');
if(($_SERVER['REQUEST_METHOD']??'')!=='GET'){header('Allow: GET');bl_course_abort(405,'GET required.');}
$role=$me['role']; $user_id=(int)$me['id'];
$logo=$conn->query('SELECT file_path FROM lms_logo LIMIT 1')->fetch_assoc();
$logo_location=bl_msg_image($logo['file_path']??null,'../../src/images/bluelearn_logo_001.png');
$pf=$conn->prepare('SELECT image_location FROM files WHERE id=? AND role=? LIMIT 1'); $pf->bind_param('is',$user_id,$role); $pf->execute(); $profile=$pf->get_result()->fetch_assoc(); $pf->close();
$location=bl_msg_image($profile['image_location']??null,'../../src/images/profile.webp');
$d=$conn->query('SELECT header_bg,left_menu_bg,right_menu_bg,body_bg,title_color,font_color,right_font_color FROM system_design LIMIT 1')->fetch_assoc()??[];
$header_bg=bl_msg_color($d['header_bg']??null,'#134B70'); $left_menu_bg=bl_msg_color($d['left_menu_bg']??null,'#134B70'); $right_menu_bg=bl_msg_color($d['right_menu_bg']??null,'#ffffff'); $body_bg=bl_msg_color($d['body_bg']??null,'#f5f7fa'); $title_color=bl_msg_color($d['title_color']??null,'#ffffff'); $font_color=bl_msg_color($d['font_color']??null,'#ffffff'); $right_font_color=bl_msg_color($d['right_font_color']??null,'#172b42'); $bshadow='#dddddd'; $heading=$header_bg;
$contacts=bl_msg_contacts($conn,$me);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Messaging Page</title>
    <link rel="stylesheet" href="home.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Miniver&family=Poppins:ital,wght@0,400;0,600;0,700;1,400;1,500&family=Roboto:ital,wght@0,100..900;1,100..900&display=swap" rel="stylesheet">
    <script src="https://kit.fontawesome.com/7b5f352106.js" crossorigin="anonymous"></script>
</head>
<body>
<div class="headerDiv" style="box-shadow: 0px 5px 10px <?= $bshadow?>; background-color: <?= $heading?>;">
        <img class="menuBtn" onclick="displayMenu()" src="<?= bl_msg_escape($logo_location) ?>">
        <h1 id="title">BlueLEARN</h1>
        <div style='text-align: right; width: inherit;'>
            <img src='<?= bl_msg_escape($location) ?>' alt='Profile' class='profileBtn' onclick="showProfileOptions()">
        </div>
    </div>
    <div class="mainContent">
        <!--The class menuNav is for the opacity disappearing in script-->
        <div class="menuDiv" id="menuDivID">
            <a href="teacher_home.php" class="menuNav">
                <img src="pics/home_image.png" alt="dashboard" class="image_icon">
                <p>Dashboard</p>
            </a>
            <a href="teacher_courses.php" class="menuNav" onclick="displayCourseOpt()" id="course_div">
                <img src="pics/course_icon_2.png" alt="Course" class="image_icon">
                <p>Courses</p>
            </a>
            <a href="teacher_message.php" class="menuNav">
                <img src="pics/msg_icon.png" alt="message" class="image_icon">
                <p>Message</p>
            </a>
            <a href="teacher_grade_courses.php" class="menuNav">
                <img src="pics/grade_icon.png" alt="grade" class="image_icon">
                <p>Grade</p>
            </a>
            <a href="announcements.php" class="menuNav">
                <img src="pics/announcement_icon.png" alt="announcement" class="image_icon">
                <p>Announcements</p>
            </a>
        </div>
        <div id="profileDivID">
            <a href="teacher_account_settings.php">
                <img src="pics/profile.png" alt="dashboard" class="image_icon account_set_icon">
                <p>Account Settings</p>
            </a>
            <button id="logoutbtn" onclick="window.location.href='create_new_password.php'">
                <img src="pics/change_password_icon.png" alt="Logout" class="image_icon account_set_icon">
                <p>Change Password</p>
            </button>
            <button id="logoutbtn" onclick="window.location.href='unblock_acc.php'">
                <img src="pics/block_account_icon.webp" alt="Block" class="image_icon account_set_icon">
                <p>Block/Unblock</p>
            </button>
            <button id="logoutbtn" onclick="window.location.href='logout.php'">
                <img src="pics/logout_icon.png" alt="Logout" class="image_icon account_set_icon">
                <p>Logout</p>
            </button>
        </div>
        <div class="currentContent" id="current_c">
<section style="padding:1rem;max-width:900px;margin:auto">
<h2 style="background:#134B70;color:white;padding:1rem">Message your <?= $role==='teacher'?'students':'teachers' ?></h2>
<p>Choose a contact connected to you through an enrolled course.</p>
<label for="bl_contact_search">Search contacts</label> <input id="bl_contact_search" type="search" placeholder="Username" style="padding:.5rem;max-width:100%">
<div id="bl_contact_list" style="margin-top:1rem">
<?php if(!$contacts->num_rows): ?><p>No eligible contacts yet.</p><?php endif; ?>
<?php while($contact=$contacts->fetch_assoc()): ?>
<a class="bl-contact" href="<?= bl_msg_page($role,true) ?>?chosen_id=<?= (int)$contact['id'] ?>" style="display:block;padding:1rem;border-bottom:1px solid #ddd;color:#134B70;text-decoration:none"><?= bl_msg_escape($contact['username']) ?></a>
<?php endwhile; ?>
</div><script>document.getElementById('bl_contact_search').addEventListener('input',function(){const q=this.value.toLowerCase();document.querySelectorAll('.bl-contact').forEach(a=>{a.style.display=a.textContent.toLowerCase().includes(q)?'block':'none';});});</script>
</section>
</div>
</div>
<script src="account_settings.js"></script>
</body>
</html>
