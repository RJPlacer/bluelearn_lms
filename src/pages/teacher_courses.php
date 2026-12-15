<?php
require_once dirname(__DIR__).'/app/Support/Frontend.php';
require_once __DIR__.'/backend_review.php';
require_once __DIR__ . '/course_security.php';
require_once dirname(__DIR__).'/app/Learning/Content.php';
bl_auth_session();
bl_auth_session();
include("connection.php");
$me=bl_session_guard($conn, 'teacher');

$logo_location = bl_auth_logo($conn);
$teacher_id=bl_auth_id('teacher');
if (($_SERVER['REQUEST_METHOD']??'')==='POST') {
    bl_course_post();
    try {
        if (isset($_POST['add_course'])) {
            $name=bl_course_text('course_name',100); $desc=bl_course_text('course_description',255);
            // Existing schema has no unique code constraint. Serialize generation across requests.
            $lock=$conn->query("SELECT GET_LOCK('bluelearn_course_codes',5) AS acquired")->fetch_assoc();
            if ((int)$lock['acquired']!==1) { throw new RuntimeException('Course creation busy'); }
            try {
                for ($attempt=0;$attempt<30;$attempt++) {
                    $code=(string)random_int(100000,999999);
                    $stmt=$conn->prepare('SELECT id FROM courses WHERE course_code=? LIMIT 1'); $stmt->bind_param('s',$code); $stmt->execute(); $used=$stmt->get_result()->fetch_assoc(); $stmt->close();
                    if (!$used) { break; }
                }
                if ($used) { throw new RuntimeException('No course code available'); }
                $conn->begin_transaction();
                $stmt=$conn->prepare('INSERT INTO courses (teacher_id,course_name,course_description,course_code) VALUES (?,?,?,?)'); $stmt->bind_param('isss',$teacher_id,$name,$desc,$code); $stmt->execute(); $id=$stmt->insert_id; $stmt->close(); bl_content_revision($conn,$id,$teacher_id,'course',$id,'create'); $conn->commit();
            } finally { $conn->query("SELECT RELEASE_LOCK('bluelearn_course_codes')"); }
            bl_course_notice('Course added successfully.');
        } elseif (isset($_POST['update_course'])) {
            $id=bl_course_id($_POST['id']??null); $conn->begin_transaction();
            $old=bl_course_owner($conn,$id,$teacher_id,true);
            $name=trim(bl_auth_post('course_name')); $desc=trim(bl_auth_post('course_description'));
            if ($name==='') { $name=$old['course_name']; } else { $name=bl_course_text('course_name',100); }
            if ($desc==='') { $desc=$old['course_description']; } else { $desc=bl_course_text('course_description',255); }
            $stmt=$conn->prepare('UPDATE courses SET course_name=?,course_description=? WHERE id=? AND teacher_id=?'); $stmt->bind_param('ssii',$name,$desc,$id,$teacher_id); $stmt->execute(); $stmt->close();
            $stmt=$conn->prepare('UPDATE enrolled_course SET course_name=?,course_desc=? WHERE course_id=? AND teacher_id=?'); $stmt->bind_param('ssii',$name,$desc,$id,$teacher_id); $stmt->execute(); $stmt->close(); bl_content_revision($conn,$id,$teacher_id,'course',$id,'metadata'); $conn->commit();
            bl_course_notice('Course updated successfully.');
        } elseif (isset($_POST['delete_course'])) {
            $id=bl_course_id($_POST['id']??null); $conn->begin_transaction(); bl_course_owner($conn,$id,$teacher_id,true);
            // Avoid silent cascading deletion of academic records. Delete only empty courses.
            $stmt=$conn->prepare('SELECT (EXISTS(SELECT 1 FROM enrolled_course WHERE course_id=?) OR EXISTS(SELECT 1 FROM lessons WHERE course_id=?) OR EXISTS(SELECT 1 FROM tasks WHERE course_id=?) OR EXISTS(SELECT 1 FROM grades WHERE course_id=?) OR EXISTS(SELECT 1 FROM final_grades WHERE course_id=?) OR EXISTS(SELECT 1 FROM quizzes WHERE course_id=?) OR EXISTS(SELECT 1 FROM course_modules WHERE course_id=?)) AS occupied');
            $stmt->bind_param('iiiiiii',$id,$id,$id,$id,$id,$id,$id); $stmt->execute(); $occupied=(int)$stmt->get_result()->fetch_assoc()['occupied']; $stmt->close();
            if ($occupied) { $conn->rollback(); bl_course_notice('Courses with enrollments, lessons, tasks or grades cannot be deleted.'); bl_auth_redirect('teacher_courses.php'); }
            $stmt=$conn->prepare('DELETE FROM courses WHERE id=? AND teacher_id=?'); $stmt->bind_param('ii',$id,$teacher_id); $stmt->execute(); $stmt->close(); $conn->commit(); bl_course_notice('Empty course deleted.');
        } else { bl_course_abort(400,'Unknown course action.'); }
    } catch (Throwable $e) { $conn->rollback(); error_log('BlueLearn: course operation failed'); bl_course_notice('Course operation could not be completed. Check the course details.'); }
    bl_auth_redirect('teacher_courses.php');
}
// Pagination variables
$records_per_page = 3; // Number of courses per page
$current_page = max(1, min(100000, (int)($_GET['page'] ?? 1))); // Current page number
$offset = ($current_page - 1) * $records_per_page; // Offset for SQL query

// Fetch pagination settings for the logged-in teacher
$settings_query = "SELECT records_per_page, sort_order FROM pagination_settings WHERE teacher_id = ?";
$settings_stmt = $conn->prepare($settings_query);
$settings_stmt->bind_param("i", $teacher_id);
$settings_stmt->execute();
$settings_result = $settings_stmt->get_result();
$settings = $settings_result->fetch_assoc();

$records_per_page = max(1, min(100, (int)($settings['records_per_page'] ?? 3))); // Default to 3 if not set
$sort_order = strtoupper((string)($settings['sort_order'] ?? 'ASC')) === 'DESC' ? 'DESC' : 'ASC'; // Default to ASC if not set
$settings_stmt->close();
$offset = ($current_page - 1) * $records_per_page;

// Fetch total number of courses
$total_courses_query = "SELECT COUNT(*) AS total FROM courses WHERE teacher_id = ?";
$total_stmt = $conn->prepare($total_courses_query);
$total_stmt->bind_param("i", $teacher_id);
$total_stmt->execute();
$total_result = $total_stmt->get_result();
$total_courses = (int)$total_result->fetch_assoc()['total'];
$current_page=bl_review_page($_GET['page']??null,$total_courses,$records_per_page);
$offset=($current_page-1)*$records_per_page;

// Fetch courses for the current page
$query = "SELECT * FROM courses WHERE teacher_id = ? ORDER BY course_name $sort_order, id ASC LIMIT ? OFFSET ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("iii", $teacher_id, $records_per_page, $offset);
$stmt->execute();
$result = $stmt->get_result();

// Collect courses into an array
$courses = [];
while ($row = $result->fetch_assoc()) {
    $courses[] = $row;
}

$total_stmt->close();
$stmt->close();
$conn->close();

// Calculate total pages
$total_pages = ceil($total_courses / $records_per_page);
$b4Mode='courses';
require dirname(__DIR__).'/app/Views/CourseWorkspace.php';
