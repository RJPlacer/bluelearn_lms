<?php
require_once dirname(__DIR__).'/app/Support/Frontend.php';
require_once __DIR__ . '/auth_security.php';
bl_auth_session();
bl_auth_session();
include("connection.php");
bl_session_guard($conn, 'teacher');
include("get_normalmode_colors.php");
include("getUserProfile.php");
include("getUsers.php");
if (!isset($_GET['course_id'])) {
    $course_id = $_SESSION['course_id'];
} else {
    $course_id = $_GET['course_id'];
}
require_once __DIR__.'/course_security.php';
$course_id=bl_course_id($course_id);
bl_course_owner($conn,$course_id,bl_auth_id('teacher'));
$_SESSION['course_id'] = $course_id;

$result = mysqli_query($conn, "SELECT * FROM lms_logo");

if (mysqli_num_rows($result) == 0) {
    echo "<script>";
    echo "window.alert('Logo not found!');";
    echo "</script>";
} else {
    $row = mysqli_fetch_assoc($result);
    $logo_location = $row['file_path'];
}
require_once __DIR__.'/backend_security.php';
$bl_directory=bl_backend_directory($conn,bl_auth_id('teacher'),$course_id);
$b5Mode='roster';
require dirname(__DIR__).'/app/Views/Assessment.php';
