<?php
require_once __DIR__.'/grade_security.php'; bl_auth_session(); require __DIR__.'/connection.php';
bl_session_guard($conn,'teacher'); $teacher=bl_auth_id('teacher');
$chosen_id=bl_course_id($_GET['chosen_id']??null); $chosen_course=bl_course_id($_GET['chosen_course']??null);
$user_info=bl_grade_context($conn,$chosen_course,$chosen_id,$teacher); $chosen_username=$user_info['username'];
$url=bl_grade_url($chosen_course,$chosen_id);
if (($_SERVER['REQUEST_METHOD']??'')==='POST') {
    bl_course_post();
    if (bl_course_id($_POST['user_id']??null)!==$chosen_id) { bl_course_abort(403,'Student context mismatch.'); }
    $actions=array_values(array_filter(['submit_grade','save_final_grade'],fn($a)=>isset($_POST[$a])));
    if (count($actions)!==1) { bl_course_abort(400,'Unknown grading action.'); }
    try {
        $conn->begin_transaction(); $ctx=bl_grade_context($conn,$chosen_course,$chosen_id,$teacher,true);
        if ($actions[0]==='submit_grade') {
            $task=bl_course_id($_POST['task_id']??null); $row=bl_task_row($conn,$task,$chosen_course); $grade=bl_grade_points($_POST['grade']??null,(int)$row['total_score']);
            $stmt=$conn->prepare('SELECT id FROM task_submissions WHERE task_id=? AND user_id=? FOR UPDATE'); $stmt->bind_param('ii',$task,$chosen_id); $stmt->execute(); $r=$stmt->get_result();
            if ($r->num_rows!==1) { throw new RuntimeException('Missing or duplicate submission'); } $sid=(int)$r->fetch_assoc()['id']; $stmt->close();
            $stmt=$conn->prepare('UPDATE task_submissions SET grade=? WHERE id=? AND task_id=? AND user_id=?'); $stmt->bind_param('iiii',$grade,$sid,$task,$chosen_id); $stmt->execute(); $stmt->close();
            $notice='Score saved. Recalculate and save the final grade if appropriate.';
            unset($_SESSION['bl_grade_saved'][$chosen_course.':'.$chosen_id]);
        } else {
            if (bl_course_id($_POST['course_id']??null)!==$chosen_course||($_POST['confirm_policy']??null)!=='1') { throw new RuntimeException('Confirmation required'); }
            $summary=bl_grade_summary($conn,$chosen_course,$chosen_id); $grade=$summary['grade']; if ($grade===null||bl_grade_points($_POST['preview_grade']??null,100)!==$grade) { throw new RuntimeException('Incomplete or changed scores'); }
            $id=(int)$ctx['enrolled_id']; $stmt=$conn->prepare('UPDATE enrolled_course SET final_grade=? WHERE enrolled_id=? AND user_id=? AND course_id=?'); $stmt->bind_param('iiii',$grade,$id,$chosen_id,$chosen_course); $stmt->execute(); $stmt->close();
            $notice='Final grade saved.';
        }
        $conn->commit(); if ($actions[0]==='save_final_grade') { $_SESSION['bl_grade_saved'][$chosen_course.':'.$chosen_id]=$grade; }
        bl_course_notice($notice);
    } catch (Throwable $e) { $conn->rollback(); error_log('BlueLearn: grade operation failed'); bl_course_notice('Grade not saved. Check score range, duplicate submissions, incomplete scores and confirmation.'); }
    bl_auth_redirect($url);
}
if (($_SERVER['REQUEST_METHOD']??'')!=='GET') { bl_course_abort(405,'GET or POST required.'); }
$summary=bl_grade_summary($conn,$chosen_course,$chosen_id);
$stmt=$conn->prepare('SELECT t.id AS task_id,t.task_name,gc.criteria_name,gc.weight_percentage FROM tasks t LEFT JOIN grading_criteria gc ON t.id=gc.task_id WHERE t.course_id=? ORDER BY t.id,gc.id'); $stmt->bind_param('i',$chosen_course); $stmt->execute(); $tasks=$stmt->get_result(); $stmt->close();
$stmt=$conn->prepare('SELECT ts.id AS submission_id,ts.task_id,ts.user_id,ts.file_path,ts.submitted_at,t.task_name,t.description,t.task_deadline,u.username,ts.grade,t.total_score FROM task_submissions ts JOIN tasks t ON ts.task_id=t.id JOIN users u ON ts.user_id=u.id WHERE ts.user_id=? AND t.course_id=? ORDER BY t.task_deadline ASC'); $stmt->bind_param('ii',$chosen_id,$chosen_course); $stmt->execute(); $submissions=$stmt->get_result(); $stmt->close();
$logo_location=bl_auth_logo($conn); include __DIR__.'/get_normalmode_colors.php'; include __DIR__.'/getUserProfile.php';
$result=$submissions;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Grading System with Criteria</title>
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
        #calculateBtn {
            padding: 0.5rem 1rem;
            background-color: blue;
            color: white;
            border-radius: 10px;
            border: none;
            transition: 0.3s ease;
            cursor: pointer;
        }
        #calculateBtn:hover {
            background-color: white;
            color: black;
            box-shadow: 0px 5px 10px rgba(0,0,0,0.5);
            transform: translateY(-4px);
        }
        #submit_grade {
            padding: 0.5rem 1rem;
            background-color: black;
            color: white;
            border-radius: 10px;
            border: none;
            transition: 0.3s ease;
            cursor: pointer;
        }
        #submit_grade:hover {
            background-color: white;
            color: black;
            box-shadow: 0px 5px 10px rgba(0,0,0,0.5);
        }
        #final_grade_div {
            padding: 1rem;
            font-size: 24px;
        }
        #send_email {
            padding: 0.5rem 1rem;
            background-color: crimson;
            color: white;
            border-radius: 10px;
            border: none;
            transition: 0.3s ease;
            cursor: pointer;
        }
        #send_email:hover {
            background-color: white;
            color: black;
            box-shadow: 0px 3px 6px rgba(0,0,0,0.5);
        }
        
    </style>
</head>
<body>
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
            <button id="logoutbtn" onclick="window.location.href=''">
                <img src="pics/block_account_icon.webp" alt="Block" class="image_icon account_set_icon">
                <p>Block/Unblock</p>
            </button>
            <button id="logoutbtn" onclick="window.location.href='logout.php'">
                <img src="pics/logout_icon.png" alt="Logout" class="image_icon account_set_icon">
                <p>Logout</p>
            </button>
        </div>
        <div class="currentContent" id="current_c"><?php bl_course_notice_html(); ?>
        <div style="padding: 20px; background-color:#134B70; color: white; text-align: center;">
            <h1>Manage Student Grades</h1>
        </div>
            <div style="display: flex; align-items: center; gap: 5px; width: 100%;">
                <h2 style="padding: 10px; width: 500px">Task & Criteria</h2>
                <div style="display: flex; justify-content: right; align-items: center; gap: 5px; width: inherit; background-color: white;">
                    <img src="pics/gmail_icon.png" alt="Gmail" height="50px" style="mix-blend-mode: darken;">
                    <form action="send_grade.php" style="display: inline;" method="POST">
<input type="hidden" name="csrf_token" value="<?= htmlspecialchars(bl_auth_csrf(), ENT_QUOTES, 'UTF-8') ?>">
                        <input type="hidden" value="<?=$chosen_course?>" name="course_id">
                        <input type="hidden" value="<?=$chosen_id?>" name="user_id">
                        <input type="hidden" value="<?= bl_grade_escape($chosen_username) ?>" name="username">
                        <button type="submit" id="send_email">Send Grade via Email</button>
                    </form>
                </div>
            </div>
            <table>
                <thead>
                    <tr>
                        <th>Task Name</th>
                        <th>Criteria Name</th>
                        <th>Weight Percentage</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($tasks->num_rows > 0): ?>
                        <?php while ($row = $tasks->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($row['task_name']); ?></td>
                                <td><?php echo htmlspecialchars($row['criteria_name'] ?? 'N/A'); ?></td>
                                <td><?php echo htmlspecialchars($row['weight_percentage'] ?? '0'); ?>%</td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="3">No tasks or criteria found.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
            <h2 style="padding: 10px;">Student Submitted Task</h2>
            <table>
                <thead>
                    <tr>
                        <th>Task Name</th>
                        <th>Description</th>
                        <th>Deadline</th>
                        <th>Submitted By</th>
                        <th>Submission File</th>
                        <th>Grade</th>
                        <th>Overall</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($result->num_rows > 0): ?>
                        <?php while ($row = $result->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($row['task_name']); ?></td>
                                <td><?php echo htmlspecialchars($row['description']); ?></td>
                                <td><?php echo htmlspecialchars($row['task_deadline']); ?></td>
                                <td><?php echo htmlspecialchars($row['username']); ?></td>
                                <td><?php if (!empty($row['file_path'])): ?><a href="download_attachment.php?kind=submission&amp;id=<?= (int)$row['submission_id'] ?>">Download</a><?php else: ?>No attachment<?php endif; ?></td>
                                <td><?php echo htmlspecialchars($row['grade'] ?? 'Not Graded'); ?></td>
                                <td><?php echo htmlspecialchars($row['total_score']); ?></td>
                                <td>
                                    <form method="POST" style="display:flex; justify-content: space-evenly;">
<input type="hidden" name="csrf_token" value="<?= htmlspecialchars(bl_auth_csrf(), ENT_QUOTES, 'UTF-8') ?>">
                                        <input type="hidden" name="task_id" value="<?php echo $row['task_id']; ?>">
                                        <input type="hidden" name="user_id" value="<?php echo $row['user_id']; ?>">
                                        <input type="number" name="grade" min="0" max="<?= (int)$row['total_score'] ?>" placeholder="Enter grade" required style="width: 100px;">
                                        <button type="submit" name="submit_grade" id="submit_grade">Submit</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7">No submissions found.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
<h2 style="padding: 10px">Final grade for <?= bl_grade_escape($user_info['lname'].', '.$user_info['fname']) ?></h2>
<div style="padding:1rem">
<p>Course: <?= bl_grade_escape($user_info['course_name']) ?>. Stored final grade: <?= bl_grade_escape($user_info['final_grade']) ?>% (legacy zero may mean not yet graded).</p>
<p>Proposed calculation: total earned points / total possible points × 100, rounded to a whole percentage. Task rubric weights describe components within a task, not weights across courses or assignments.</p>
<?php if ($summary['grade']===null): ?>
<p>Final grade unavailable: <?= (int)$summary['pending'] ?> of <?= (int)$summary['count'] ?> tasks have missing, duplicate or invalid scores, or no tasks exist. No grade will be saved.</p>
<?php else: ?>
<p>Calculated grade: <strong><?= (int)$summary['grade'] ?>%</strong> (<?= (int)$summary['earned'] ?>/<?= (int)$summary['total'] ?> points).</p>
<form method="POST">
<input type="hidden" name="csrf_token" value="<?= htmlspecialchars(bl_auth_csrf(), ENT_QUOTES, 'UTF-8') ?>">
<input type="hidden" name="user_id" value="<?= (int)$chosen_id ?>"><input type="hidden" name="course_id" value="<?= (int)$chosen_course ?>"><input type="hidden" name="preview_grade" value="<?= (int)$summary['grade'] ?>">
<label><input type="checkbox" name="confirm_policy" value="1" required> I confirm that the points-based calculation matches this course's grading policy.</label><br>
<button type="submit" name="save_final_grade">Save Final Grade</button>
</form>
<?php endif; ?>
</div>
        </div>
    </div>
    <script src="account_settings.js"></script>
</body>
</html>

<?php
$conn->close();
?>
