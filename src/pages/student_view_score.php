<?php
require_once dirname(__DIR__).'/app/Support/Frontend.php';
require_once __DIR__ . '/auth_security.php';
bl_auth_session();
include("connection.php");
bl_session_guard($conn, 'student');

$result = mysqli_query($conn, "SELECT * FROM lms_logo");

if (mysqli_num_rows($result) == 0) {
    echo "<script>";
    echo "window.alert('Logo not found!');";
    echo "</script>";
} else {
    $row = mysqli_fetch_assoc($result);
    $logo_location = $row['file_path'];
}

$result2 = mysqli_query($conn, "SELECT * FROM system_design");

if (mysqli_num_rows($result2) == 0) {
    echo "<script>";
    echo "window.alert('Bg not found!');";
    echo "</script>";
} else {
    $row2 = mysqli_fetch_assoc($result2);
    $header_bg = $row2['header_bg'];
    $left_menu_bg = $row2['left_menu_bg'];
    $right_menu_bg = $row2['right_menu_bg'];
    $body_bg = $row2['body_bg'];
    $title_color = $row2['title_color'];
    $font_color = $row2['font_color'];
    $right_font_color = $row2['right_font_color'];
}
require_once __DIR__.'/backend_review.php';
$bl_student=bl_session_guard($conn,'student');
$bl_scores=bl_review_student_scores($conn,(int)$bl_student['id']);
$b5Mode='student';
require dirname(__DIR__).'/app/Views/Assessment.php';
