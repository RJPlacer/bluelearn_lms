<?php
require_once __DIR__ . '/announcement_security.php';
bl_auth_session();
require __DIR__ . '/connection.php';
$me=bl_session_guard($conn);
$method=$_SERVER['REQUEST_METHOD']??'';
if($me['role']!=='teacher'){
    if($method==='GET')bl_auth_redirect('home.php');
    bl_course_abort(403,'Only teachers can manage announcements.');
}
$teacher=(int)$me['id'];
if($method==='POST')bl_announce_mutate($conn,$teacher);
if($method!=='GET'){header('Allow: GET, POST');bl_course_abort(405,'Method not allowed.');}
try{
    $announcements=$conn->query('SELECT a.id,a.title,a.content,a.created_at,a.author_teacher_id,u.username AS author_name FROM announcements a LEFT JOIN users u ON u.id=a.author_teacher_id ORDER BY a.created_at DESC,a.id DESC');
    $logo=$conn->query('SELECT file_path FROM lms_logo LIMIT 1')->fetch_assoc();
    $logo_location=bl_msg_image($logo['file_path']??null,'../images/bluelearn_logo_001.png');
    $pf=$conn->prepare('SELECT image_location FROM files WHERE id=? AND role=\'teacher\' LIMIT 1');
    $pf->bind_param('i',$teacher);$pf->execute();$profile=$pf->get_result()->fetch_assoc();$pf->close();
    $location=bl_msg_image($profile['image_location']??null,'../images/profile.webp');
    $d=$conn->query('SELECT header_bg FROM system_design LIMIT 1')->fetch_assoc()??[];
    $heading=bl_msg_color($d['header_bg']??null,'#134B70');$bshadow='#dddddd';
}catch(Throwable $e){error_log('BlueLearn: announcement read failed');bl_course_abort(503,'Announcements unavailable. Verify database migration 003 and contact support.');}
$notice=$_SESSION['bl_announce_notice']??'';unset($_SESSION['bl_announce_notice']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CRUD Announcements</title>
    <link rel="stylesheet" href="../css/home.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Miniver&family=Poppins:ital,wght@0,400;0,600;0,700;1,400;1,500&family=Roboto:ital,wght@0,100..900;1,100..900&display=swap" rel="stylesheet">
    <script src="https://kit.fontawesome.com/7b5f352106.js" crossorigin="anonymous"></script>
    <style>
        #addAnnouncementBtn {
            padding: 0.5rem 1rem;
            background-color: blue;
            color: white;
            border-radius: 10px;
            border: none;
            transition: 0.3s ease;
            cursor: pointer;
        }
        #addAnnouncementBtn:hover {
            background-color: white;
            color: black;
            box-shadow: 0px 5px 10px rgba(0,0,0,0.5);
            transform: translateY(-4px);
        }
        #updateBtn, #deleteBtn {
            padding: 10px;
            border: none;
            cursor: pointer;
            border-radius: 5px;
        }
        #deleteBtn {
            background-color: red;
            color: white;
        }
        #updateBtn {
            background-color: blue;
            color: white;
        }
        .input_title {
            font-size: 18px;
        }
        #create_form h2 {text-align: center;}
        #create_form {
            border: 1px solid #ccc;
            border-radius: 8px;
            padding: 1rem;
            margin-bottom: 1rem;
            background-color: #01377D;
            color: #fff;
        }
        .announcement-table {margin: 0 auto;}
        .announcement-table input, .announcement-table textarea {
            width: 100%;
            padding: 0.5rem;
            font-size: 21px;
            margin: 10px;
            border-radius: 15px;
        }
        .input-container input {
            border: none;
            border-bottom: 2px solid black;
        }
        .input-container textarea {
            border: 2px solid gray;
            border-radius: 10px;
            height: 100%;
            width: 300px;
        }
    </style>
<link rel="stylesheet" href="../css/b8-responsive.css">
<script src="../js/b8-accessibility.js" defer></script>
</head>

<body id="homebg" class="bl-b8-portal">
    <div class="headerDiv" style="box-shadow: 0px 5px 10px <?= $bshadow?>; background-color: <?= $heading?>;">
        <img class="menuBtn" onclick="displayMenu()" src="<?= bl_announce_escape($logo_location) ?>">
        <h1 id="title">BlueLEARN</h1>
        <div style='text-align: right; width: inherit;'>
            <img src='<?= bl_announce_escape($location) ?>' alt='Profile' class='profileBtn' onclick="showProfileOptions()">
        </div>
    </div>
    <div class="mainContent">
        <!--The class menuNav is for the opacity disappearing in script background-color:#134B70;-->
        <div class="menuDiv" id="menuDivID">
            <a href="teacher_home.php" class="menuNav">
                <img src="../images/home_image.png" alt="dashboard" class="image_icon">
                <p>Dashboard</p>
            </a>
            <a href="teacher_courses.php" class="menuNav" onclick="displayCourseOpt()" id="course_div">
                <img src="../images/course_icon_2.png" alt="Course" class="image_icon">
                <p>Courses</p>
            </a>
            <a href="teacher_message.php" class="menuNav">
                <img src="../images/msg_icon.png" alt="message" class="image_icon">
                <p>Message</p>
            </a>
            <a href="teacher_grade_courses.php" class="menuNav">
                <img src="../images/grade_icon.png" alt="grade" class="image_icon">
                <p>Grade</p>
            </a>
            <a href="announcements.php" class="menuNav">
                <img src="../images/announcement_icon.png" alt="announcement" class="image_icon">
                <p>Announcements</p>
            </a>
        </div>
        <div id="profileDivID">
            <a href="teacher_account_settings.php">
                <img src="../images/profile.png" alt="dashboard" class="image_icon account_set_icon">
                <p>Account Settings</p>
            </a>
            <button id="logoutbtn" onclick="window.location.href='create_new_password.php'">
                <img src="../images/change_password_icon.png" alt="Logout" class="image_icon account_set_icon">
                <p>Change Password</p>
            </button>
            <button id="logoutbtn" onclick="window.location.href='unblock_acc.php'">
                <img src="../images/block_account_icon.webp" alt="Block" class="image_icon account_set_icon">
                <p>Block/Unblock</p>
            </button>
            <button id="logoutbtn" onclick="window.location.href='logout.php'">
                <img src="../images/logout_icon.png" alt="Logout" class="image_icon account_set_icon">
                <p>Logout</p>
            </button>
        </div>
        <div class="currentContent" id="current_c">
<section style="padding:1rem">
<h2>Existing Announcements</h2>
<p>Announcements remain visible across BlueLearn. You may edit or delete only announcements you created. Existing unassigned announcements are read-only.</p>
<?php if($notice!==''): ?><p role="status"><?= bl_announce_escape($notice) ?></p><?php endif; ?>
<?php if(!$announcements->num_rows): ?><p>No announcements found.</p><?php else: ?>
<div style="overflow-x:auto"><table style="width:100%;text-align:center">
<thead><tr><th>ID</th><th>Title</th><th>Content</th><th>Created At</th><th>Author</th><th>Actions</th></tr></thead><tbody>
<?php while($row=$announcements->fetch_assoc()): ?>
<tr><td><?= (int)$row['id'] ?></td><td><?= bl_announce_escape($row['title']) ?></td>
<td style="white-space:pre-wrap;overflow-wrap:anywhere"><?= bl_announce_escape($row['content']) ?></td>
<td><?= bl_announce_escape($row['created_at']) ?></td><td><?= bl_announce_escape($row['author_name']??'Legacy / unassigned') ?></td>
<td><?php if(bl_announce_can_edit($row['author_teacher_id'],$teacher)): ?>
<form method="POST" action="announcements.php" class="input-container" style="display:inline-block">
<input type="hidden" name="csrf_token" value="<?= bl_announce_escape(bl_auth_csrf()) ?>">
<input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
<input type="hidden" name="announcement_action" value="update">
<label>Title <input type="text" name="title" required maxlength="255" value="<?= bl_announce_escape($row['title']) ?>"></label><br>
<label>Content <textarea name="content" required maxlength="12000"><?= bl_announce_escape($row['content']) ?></textarea></label>
<button type="submit" style="background:blue;color:white;padding:.6rem;border:0;border-radius:5px">Update</button></form>
<form method="POST" action="announcements.php" style="display:inline-block" onsubmit="return confirm('Delete this announcement?');">
<input type="hidden" name="csrf_token" value="<?= bl_announce_escape(bl_auth_csrf()) ?>">
<input type="hidden" name="id" value="<?= (int)$row['id'] ?>"><input type="hidden" name="announcement_action" value="delete">
<button type="submit" style="background:#b00020;color:white;padding:.6rem;border:0;border-radius:5px">Delete</button></form>
<?php else: ?><span>Read only</span><?php endif; ?></td></tr>
<?php endwhile; ?></tbody></table></div><?php endif; ?>
<div id="create_form" style="margin-top:1rem"><h2>Create Announcement</h2>
<form method="POST" action="announcements.php" style="padding:1rem">
<input type="hidden" name="csrf_token" value="<?= bl_announce_escape(bl_auth_csrf()) ?>">
<input type="hidden" name="announcement_action" value="create">
<p><label>Title <input type="text" name="title" maxlength="255" required class="input_title"></label></p>
<p><label>Content <textarea name="content" rows="4" maxlength="12000" required style="width:100%"></textarea></label></p>
<button type="submit" id="addAnnouncementBtn">Create Announcement</button>
</form></div></section></div></div>
<script src="../js/account_settings.js"></script></body></html>
