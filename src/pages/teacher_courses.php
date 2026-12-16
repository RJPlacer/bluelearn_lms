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
        if (isset($_POST['save_preferences'])) {
            $perPage=filter_var($_POST['records_per_page']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>100]]);
            $order=bl_auth_post('sort_order');
            if (!$perPage || !in_array($order,['ASC','DESC'],true)) bl_course_abort(400,'Invalid course list preferences.');
            $conn->begin_transaction();
            $conn->execute_query('SELECT id FROM users WHERE id=? FOR UPDATE',[$teacher_id]);
            $existing=$conn->execute_query('SELECT id FROM pagination_settings WHERE teacher_id=? LIMIT 1',[$teacher_id])->fetch_row();
            if ($existing) {
                $conn->execute_query('UPDATE pagination_settings SET records_per_page=?,sort_order=? WHERE teacher_id=?',[$perPage,$order,$teacher_id]);
            } else {
                $conn->execute_query('INSERT INTO pagination_settings (teacher_id,records_per_page,sort_order) VALUES (?,?,?)',[$teacher_id,$perPage,$order]);
            }
            $conn->commit();
            bl_course_notice('Course list preferences saved.');
            bl_auth_redirect('teacher_courses.php?preferences=1#course-list-preferences');
        } elseif (isset($_POST['add_course'])) {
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
            bl_course_abort(410,'Use Course options in the Content workspace.');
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
$settings = $conn->execute_query(
    'SELECT records_per_page,sort_order FROM pagination_settings WHERE teacher_id=? LIMIT 1',[$teacher_id]
)->fetch_assoc() ?? [];
$records_per_page = max(1,min(100,(int)($settings['records_per_page']??3)));
$sort_order = strtoupper((string)($settings['sort_order']??'ASC'))==='DESC'?'DESC':'ASC';

$catalog = is_string($_GET['catalog']??null) && in_array($_GET['catalog'],['all','active','archived'],true) ? $_GET['catalog'] : 'all';
$search = is_string($_GET['q']??null) ? mb_substr(trim($_GET['q']),0,100) : '';
$scope = " WHERE teacher_id=? AND course_name LIKE ? ESCAPE '!'".match ($catalog) {
    'active'=>' AND archived_at IS NULL',
    'archived'=>' AND archived_at IS NOT NULL',
    default=>'',
};
$args = [$teacher_id,bl_content_search_pattern($search)];
$total_courses = (int)$conn->execute_query('SELECT COUNT(*) FROM courses'.$scope,$args)->fetch_row()[0];
$current_page = bl_review_page($_GET['page']??null,$total_courses,$records_per_page);
$offset = ($current_page-1)*$records_per_page;
$result = $conn->execute_query(
    'SELECT * FROM courses'.$scope." ORDER BY course_name $sort_order,id LIMIT ? OFFSET ?",
    [...$args,$records_per_page,$offset]
);

// Collect courses into an array
$courses = [];
while ($row = $result->fetch_assoc()) {
    $courses[] = $row;
}

$conn->close();

// Calculate total pages
$total_pages = ceil($total_courses / $records_per_page);
$b4Mode='courses';
require dirname(__DIR__).'/app/Views/CourseWorkspace.php';
