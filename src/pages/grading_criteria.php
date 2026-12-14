<?php
require_once __DIR__.'/grade_security.php'; bl_auth_session(); require __DIR__.'/connection.php';
bl_session_guard($conn,'teacher'); $teacher=bl_auth_id('teacher');
$selected=isset($_GET['task_id'])?bl_course_id($_GET['task_id']):null;
if (($_SERVER['REQUEST_METHOD']??'')==='POST') {
    bl_course_post(); if (!isset($_POST['replace_criteria'])) { bl_course_abort(400,'Unknown criteria action.'); }
    $task=bl_course_id($_POST['task_id']??null); $items=bl_task_criteria();
    try { $conn->begin_transaction(); $row=bl_grade_criteria_task($conn,$task,$teacher,true); if (bl_task_has_records($conn,$task)) { throw new RuntimeException('Academic records exist'); }
        $stmt=$conn->prepare('DELETE FROM grading_criteria WHERE task_id=?'); $stmt->bind_param('i',$task); $stmt->execute(); $stmt->close();
        $stmt=$conn->prepare('INSERT INTO grading_criteria (task_id,criteria_name,weight_percentage) VALUES (?,?,?)'); foreach ($items as [$label,$weight]) { $stmt->bind_param('isi',$task,$label,$weight); $stmt->execute(); } $stmt->close(); $conn->commit(); bl_course_notice('Criteria saved.');
    } catch (Throwable $e) { $conn->rollback(); error_log('BlueLearn: criteria operation failed'); bl_course_notice('Criteria not saved. Tasks with academic records cannot be modified.'); }
    bl_auth_redirect('grading_criteria.php?task_id='.$task);
}
if (($_SERVER['REQUEST_METHOD']??'')!=='GET') { bl_course_abort(405,'GET or POST required.'); }
$stmt=$conn->prepare('SELECT t.id,t.task_name,c.course_name FROM tasks t JOIN courses c ON c.id=t.course_id WHERE c.teacher_id=? ORDER BY c.course_name,t.task_name'); $stmt->bind_param('i',$teacher); $stmt->execute(); $options=$stmt->get_result(); $stmt->close();
$items=[];$locked=false;
if ($selected!==null) { $taskrow=bl_grade_criteria_task($conn,$selected,$teacher); $locked=bl_task_has_records($conn,$selected); $stmt=$conn->prepare('SELECT criteria_name,weight_percentage FROM grading_criteria WHERE task_id=? ORDER BY id'); $stmt->bind_param('i',$selected); $stmt->execute(); $items=$stmt->get_result()->fetch_all(MYSQLI_ASSOC); $stmt->close(); }
$logo_location=bl_auth_logo($conn);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Criteria</title>
    <link rel="stylesheet" href="home.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Miniver&family=Poppins:ital,wght@0,400;0,600;0,700;1,400;1,500&family=Roboto:ital,wght@0,100..900;1,100..900&display=swap" rel="stylesheet">
    <script src="https://kit.fontawesome.com/7b5f352106.js" crossorigin="anonymous"></script>
    <style>
        body { font-family: Arial, sans-serif;}
        table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        table, th, td { border: 1px solid #ddd; }
        th, td { padding: 10px; text-align: left; }
        th { background-color: #f4f4f4; }
        .success {
            position: absolute;
            top: 0px;
            left: 50%;
            transform: translateX(-50%);
            padding: 3rem;
            font-size: 24px;
            z-index: 15;
            color: green; 
        }
        .error { 
            position: absolute;
            top: 0px;
            left: 50%;
            transform: translateX(-50%);
            z-index: 15;
            color: red; 
        }
        .courses_cruds_container {
            display: flex;
            justify-content: center;
            align-items: center;
            height: 400px;
        }
        .form-container {
            padding: 10px 15px;
            display: none;
            width: 70%;
            height: 100%;
        }
        .form-container.active {
            display: block;
        }
        .form-container input {
            margin: 1rem 0;
            font-size: 21px;
        }
        .form-container form button {
            padding: 10px 20px;
            width: 50%;
            margin: 1rem 0;
            border: none;
            cursor: pointer;
            border-radius: 10px;
            font-size: 16px;
            background-color: yellowgreen;
            color: white;
            font-weight: bold;
            transition: 0.3s ease;
        }
        .form-container button:hover {
            background-color: green;
        }
        .right_div_cruds {
            margin-top: 20px;
            width: 50%;
            text-align: center;
            height: 100%;
            padding: 2rem 0;
        }
        .right_div_cruds button {
            padding: 10px 20px;
            margin: 10px 0;
            font-size: 16px;
            width: 225px;
            background-color: #134B70;
            color: white;
            border: none;
            cursor: pointer;
            border-radius: 10px;
            transition: 0.3s ease;
        }
        .right_div_cruds button:hover {
            background-color: white;
            transform: translateY(-5px);
            color: black;
            box-shadow: 0px 0px 10px rgba(0,0,0,0.5);
        }
        #delete_multiple {
            padding: 0.5rem;
            margin: 10px 0;
            font-size: 14px;
            width: 175px;
            cursor: pointer;
            border: none;
            background-color: #134B70;
            color: white;
            border-radius: 10px;
            transition: 0.3s ease;
        }
        #delete_multiple:hover {
            box-shadow: 0px 5px 10px rgba(0,0,0,0.5);
        }
    </style>
</head>
<body>
<?php include("get_normalmode_colors.php"); include("getUserProfile.php");?>
<div class="headerDiv" style="box-shadow: 0px 5px 10px <?= $bshadow?>; background-color: <?= $heading?>;">
        <img class="menuBtn" onclick="displayMenu()" src="<?=$logo_location?>">
        <h1 id="title">BlueLEARN</h1>
        <div style='text-align: right; width: inherit;'>
            <img src='<?= $location?>' alt='Profile' class='profileBtn' onclick="showProfileOptions()">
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
            <a href="teacher_grade.php" class="menuNav">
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
            <button id="logoutbtn" onclick="window.location.href='forgot_password.php'">
                <img src="pics/change_password_icon.png" alt="Logout" class="image_icon account_set_icon">
                <p>Change Password</p>
            </button>
            <button id="logoutbtn" onclick="window.location.href='logout.php'">
                <img src="pics/logout_icon.png" alt="Logout" class="image_icon account_set_icon">
                <p>Logout</p>
            </button>
        </div>
        <div class="currentContent" id="current_c">
<h1 style="padding:1rem">Manage grading criteria</h1>
<div style="padding:1rem"><?php bl_course_notice_html(); ?>
<form method="GET"><label>Task <select name="task_id" required><option value="">Select a task</option><?php while($row=$options->fetch_assoc()): ?><option value="<?= (int)$row['id'] ?>" <?= $selected===(int)$row['id']?'selected':'' ?>><?= bl_grade_escape($row['course_name'].' — '.$row['task_name']) ?></option><?php endwhile; ?></select></label> <button>Open</button></form>
<?php if ($selected!==null): ?>
<h2><?= bl_grade_escape($taskrow['task_name']) ?></h2>
<?php if($locked): ?><p>Criteria are read-only because this task contains submissions or grades.</p><ul><?php foreach($items as $item): ?><li><?= bl_grade_escape($item['criteria_name']) ?> — <?= bl_grade_escape($item['weight_percentage']) ?>%</li><?php endforeach; ?></ul>
<?php else: ?>
<p>Replace the complete rubric in one operation. Whole-number weights must total 100%.</p>
<form method="POST"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars(bl_auth_csrf(), ENT_QUOTES, 'UTF-8') ?>"><input type="hidden" name="task_id" value="<?= (int)$selected ?>"><div id="rubric_rows">
<?php foreach($items?:[['criteria_name'=>'','weight_percentage'=>100]] as $item): ?>
<div><input name="criteria_name[]" aria-label="Criterion" required value="<?= bl_grade_escape($item['criteria_name']) ?>"><input type="number" name="weight_percentage[]" aria-label="Weight" min="1" max="100" step="1" required value="<?= bl_grade_escape((float)$item['weight_percentage']) ?>"><button type="button" onclick="this.parentElement.remove()">Remove</button></div>
<?php endforeach; ?></div><button type="button" id="add_rubric">Add criterion</button> <button type="submit" name="replace_criteria">Save complete rubric</button></form>
<script>document.getElementById('add_rubric').onclick=function(){const box=document.getElementById('rubric_rows');if(box.children.length>=30)return;const row=document.createElement('div');row.innerHTML='<input name="criteria_name[]" aria-label="Criterion" required><input type="number" name="weight_percentage[]" aria-label="Weight" min="1" max="100" step="1" required><button type="button">Remove</button>';row.lastElementChild.onclick=()=>row.remove();box.appendChild(row);};</script>
<?php endif; endif; ?></div>
</div>
</div>
    <script src="account_settings.js"></script>
    
</body>
</html>
