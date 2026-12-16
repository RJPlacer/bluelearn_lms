<?php
require_once dirname(__DIR__).'/app/Learning/SubmissionReview.php';
bl_auth_session();
require __DIR__.'/connection.php';
$me = bl_session_guard($conn,'teacher');
$teacher = (int)$me['id'];
header('Cache-Control: private, no-store');
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if (!in_array($method,['GET','POST'],true)) {
    header('Allow: GET, POST');
    bl_course_abort(405,'GET or POST required.');
}

$filters = [];
foreach (['course_id','task_id','student_id','page'] as $field) {
    $filters[$field] = filter_var($_GET[$field] ?? null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>2147483647]]) ?: 0;
}
$filters['page'] = max(1,min(10000,$filters['page']));
$filters['q'] = is_string($_GET['q'] ?? null) ? mb_substr(trim($_GET['q']),0,100) : '';
$statuses = ['pending'=>'Needs grading','all'=>'All submissions','graded'=>'Graded','duplicates'=>'Duplicates'];
$filters['status'] = isset($_GET['status']) && is_string($_GET['status']) && isset($statuses[$_GET['status']]) ? $_GET['status'] : 'pending';
$selected = isset($_GET['submission_id']) ? bl_course_id($_GET['submission_id']) : 0;
$detail = $selected ? (bl_review_rows($conn,$teacher,[],$selected)[0] ?? null) : null;
if ($selected && !$detail) {
    bl_course_abort(404,'Submission unavailable.');
}
$url = static fn(array $changes = []) => 'review_submissions.php?'.http_build_query(array_filter(array_replace($filters,$changes),static fn($value)=>$value!==0 && $value!==''));
$error = '';
if ($method === 'POST') {
    bl_course_post();
    if (!$detail) {
        bl_course_abort(400,'Select a submission.');
    }
    try {
        bl_review_save($conn,$teacher,$detail,$_POST);
        unset($_SESSION['bl_grade_saved'][$detail['course_id'].':'.$detail['user_id']]);
        $next = $selected;
        if (isset($_POST['save_next'])) {
            $row = bl_review_rows($conn,$teacher,$filters,0,$detail)[0] ?? null;
            $next = (int)($row['id'] ?? 0);
        }
        bl_course_notice($next || !isset($_POST['save_next']) ? 'Review saved.' : 'Review saved. You reached the end of this queue.');
        bl_auth_redirect($url(['submission_id'=>$next]));
    } catch (DomainException $failure) {
        $error = $failure->getMessage();
    } catch (Throwable $failure) {
        error_log('BlueLearn: submission review save failed');
        $error = 'The review could not be saved. Retry after the connection is restored.';
    }
    http_response_code(409);
}
$courses = $conn->execute_query('SELECT id,course_name FROM courses WHERE teacher_id=? ORDER BY course_name',[$teacher])->fetch_all(MYSQLI_ASSOC);
$tasks = $conn->execute_query(
    'SELECT t.id,t.task_name,c.course_name FROM tasks t JOIN courses c ON c.id=t.course_id
     WHERE c.teacher_id=? AND (?=0 OR c.id=?) ORDER BY c.course_name,t.task_name',
    [$teacher,$filters['course_id'],$filters['course_id']]
)->fetch_all(MYSQLI_ASSOC);
$rows = bl_review_rows($conn,$teacher,$filters);
$roster = $filters['task_id'] ? bl_review_roster($conn,$teacher,$filters['task_id']) : [];
$pending = bl_review_total($conn,$teacher);
$now = $conn->query('SELECT NOW()')->fetch_row()[0];
$history = $criteria = [];
if ($detail) {
    $criteria = $conn->execute_query('SELECT criteria_name,weight_percentage FROM grading_criteria WHERE task_id=? ORDER BY id',[$detail['task_id']])->fetch_all(MYSQLI_ASSOC);
    $history = $conn->execute_query('SELECT feedback_text,created_at FROM assignment_feedback WHERE submission_id=? ORDER BY id DESC',[$selected])->fetch_all(MYSQLI_ASSOC);
}
require dirname(__DIR__).'/app/Views/SubmissionReview.php';

