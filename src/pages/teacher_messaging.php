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
if(!isset($_GET['chosen_id'])){bl_auth_redirect(bl_msg_page($role));}
$chosen_id=bl_course_id($_GET['chosen_id']); $peer=bl_msg_peer($conn,$me,$chosen_id);
$before=isset($_GET['before'])?bl_course_id($_GET['before']):2147483648;
[$messages,$older]=bl_msg_history($conn,$user_id,$chosen_id,$before);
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
    <style>
        #rightdiv {
            color: white;
            background-color: #134B70;
            padding: 1rem;
            display: flex;
            align-items: center;
            column-gap: 1rem;
        }
        #leftdiv {
            width: 100%;
            height: 100%;
            display: flex;
            flex-direction: column;
            align-items: flex-start; /* Align messages vertically */
            padding: 10px;
            background-color: black;
        }

        #message-container {
            width: 100%;
            max-height: 400px; /* Adjust based on your layout */
            overflow-y: auto;
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        #message {
            padding: 10px;
            border-radius: 10px;
            width: 100%;
        }
        .message {
            padding: 10px;
            border-radius: 10px;
            margin-bottom: 10px;
            max-width: 70%;
            word-wrap: break-word;
            font-size: 14px;
        }

        .sender-message {
            background-color: blue;
            align-self: flex-end; /* Align sender's messages to the right */
            text-align: right;
            color: white;
        }

        .receiver-message {
            background-color: lightblue;
            align-self: flex-start; /* Align receiver's messages to the left */
            text-align: left;
            color: black;
        }

        #send_message_form {
            width: 100%;
            display: flex;
            background-color: black;
            padding: 1rem;
            column-gap: 1rem;
        }
            /*Message Section Page*/

        #send_msg {
            width: 200px;
            font-size: 21px;
            border-radius: 10px;
            padding-bottom: 5px;
            padding-top: 5px;
            border: none;
            background-color: #01377D;
            color: white;
            cursor: pointer;
            transition: 0.3s ease;
        }

        #send_msg:hover {
            background-color: blue;
            color: white;
        }
    </style>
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
<section style="max-width:900px;margin:auto;padding:1rem">
<a href="<?= bl_msg_page($role) ?>">Back to contacts</a>
<h2 style="background:#134B70;color:white;padding:1rem"><?= bl_msg_escape($peer['username']) ?></h2>
<?php if($older && count($messages)): ?><a href="<?= bl_msg_page($role,true) ?>?chosen_id=<?= $chosen_id ?>&amp;before=<?= (int)$messages[0]['id'] ?>">Older messages</a><?php endif; ?>
<?php if(isset($_GET['before'])): ?> <a href="<?= bl_msg_page($role,true) ?>?chosen_id=<?= $chosen_id ?>">Latest messages</a><?php endif; ?>
<div id="message-container" style="height:400px;max-height:60vh;overflow:auto;background:#f4f6f9;padding:.75rem;display:flex;flex-direction:column;gap:.5rem">
<?php if(!$messages): ?><p>No messages yet.</p><?php endif; ?>
<?php foreach($messages as $msg): $mine=(int)$msg['sender_id']===$user_id; ?>
<div style="align-self:<?= $mine?'flex-end':'flex-start' ?>;max-width:85%;padding:.7rem 1rem;border-radius:10px;overflow-wrap:anywhere;background:<?= $mine?'#134B70':'#e1e8ef' ?>;color:<?= $mine?'white':'#182b40' ?>">
<div style="white-space:pre-wrap"><?= bl_msg_escape($msg['message']) ?></div><small><?= bl_msg_escape($msg['created_at']) ?></small></div>
<?php endforeach; ?>
</div>
<form method="POST" action="send_message.php" style="display:flex;gap:.5rem;margin-top:1rem;align-items:center">
<input type="hidden" name="csrf_token" value="<?= bl_msg_escape(bl_auth_csrf()) ?>">
<input type="hidden" name="receiver_id" value="<?= $chosen_id ?>">
<textarea name="message" required maxlength="2000" aria-label="Message" placeholder="Write a message" style="flex:1;min-width:0;padding:.5rem"></textarea><button type="submit">Send</button></form>
</section><script>const box=document.getElementById('message-container');box.scrollTop=box.scrollHeight;</script>
</div>
</div>
<script src="account_settings.js"></script>
</body>
</html>
