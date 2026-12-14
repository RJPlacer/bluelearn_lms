<?php
// BlueLearn B3: role-checked read-only dashboard controller.
require_once __DIR__.'/course_security.php';
require_once __DIR__.'/backend_review.php';
require_once dirname(__DIR__).'/app/Support/Frontend.php';
bl_auth_session();
require __DIR__.'/connection.php';
$portalRole = 'student';
$portalDirectory = false;
$me = bl_session_guard($conn,$portalRole);
$portalCourses = [];
$totalCourses = 0;
$currentPage = 1;
$totalPages = 1;
$portalAnnouncements = [];
try {
    if ($portalRole === 'student') {
        $id = (int)$me['id'];
        $limit = $portalDirectory ? 12 : 3;
        $st = $conn->prepare('SELECT COUNT(*) AS total FROM enrolled_course WHERE user_id=?');
        $st->bind_param('i',$id); $st->execute();
        $totalCourses = (int)$st->get_result()->fetch_assoc()['total']; $st->close();
        $totalPages = max(1,(int)ceil($totalCourses/$limit));
        $currentPage = bl_review_page($_GET['page']??null,$totalCourses,$limit);
        $offset = ($currentPage-1)*$limit;
        $st = $conn->prepare('SELECT course_id,course_name,course_desc FROM enrolled_course WHERE user_id=? ORDER BY enrolled_id LIMIT ? OFFSET ?');
        $st->bind_param('iii',$id,$limit,$offset); $st->execute();
        $portalCourses = $st->get_result()->fetch_all(MYSQLI_ASSOC); $st->close();
    }
    if (!$portalDirectory) {
        $rs = $conn->query('SELECT title,content,created_at FROM announcements ORDER BY created_at DESC');
        $portalAnnouncements = $rs->fetch_all(MYSQLI_ASSOC); $rs->close();
    }
} catch (Throwable $e) {
    error_log('BlueLearn: portal overview query failed');
    http_response_code(503); exit('Dashboard temporarily unavailable.');
}
$conn->close();
require dirname(__DIR__).'/app/Views/PortalOverview.php';
