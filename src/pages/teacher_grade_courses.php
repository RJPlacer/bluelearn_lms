<?php
require_once dirname(__DIR__).'/app/Support/Frontend.php';
require_once __DIR__.'/backend_review.php';
require_once __DIR__ . '/auth_security.php';
bl_auth_session();
bl_auth_session();
include("connection.php");
bl_session_guard($conn, 'teacher');
include("get_normalmode_colors.php"); include("getUserProfile.php");
$result = mysqli_query($conn, "SELECT * FROM lms_logo");

if (mysqli_num_rows($result) == 0) {
    echo "<script>";
    echo "window.alert('Logo not found!');";
    echo "</script>";
} else {
    $row = mysqli_fetch_assoc($result);
    $logo_location = $row['file_path'];
}
$teacher_id = $_SESSION['teacher_id'];

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') { http_response_code(405); header('Allow: GET'); exit('Use the course management page.'); }

$autoSlideResult = mysqli_query($conn, "SELECT is_auto_slide FROM system_design LIMIT 1");
$is_auto_slide = 0; // Default to manual if not set
if ($autoSlideResult && mysqli_num_rows($autoSlideResult) > 0) {
    $row = mysqli_fetch_assoc($autoSlideResult);
    $is_auto_slide = $row['is_auto_slide'];
}

// Display Courses
$query = "SELECT * FROM courses WHERE teacher_id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $teacher_id);
$stmt->execute();
$result = $stmt->get_result();

// Collect courses into an array for slides
$courses = [];
while ($row = $result->fetch_assoc()) {
    $courses[] = $row;
}

$stmt->close();
$conn->close();
$b5Mode='courses';
require dirname(__DIR__).'/app/Views/Assessment.php';
