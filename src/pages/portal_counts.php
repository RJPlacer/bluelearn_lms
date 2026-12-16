<?php
require_once __DIR__.'/auth_security.php';
header('Cache-Control: private, no-store');
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
    header('Allow: GET');
    http_response_code(405);
    exit;
}

bl_auth_session();
$role = $_SESSION['role'] ?? '';
$admin = $role === '' && isset($_SESSION['bl_admin']);
if (!$admin && !in_array($role, ['teacher', 'student'], true)) {
    http_response_code(403);
    exit;
}
require __DIR__.'/connection.php';

$counts = [];
if ($admin) {
    require_once __DIR__.'/admin_security.php';
    bl_admin_guard($conn, false);
    session_write_close();
    $counts['accounts'] = (int) $conn->query("SELECT COUNT(*) FROM users WHERE role IN ('teacher','student')")->fetch_row()[0];
} else {
    require_once __DIR__.'/inbox_security.php';
    require_once dirname(__DIR__).'/app/Learning/Notifications.php';
    $me = bl_session_guard($conn, $role);
    session_write_close();
    $counts['messages'] = bl_inbox_unread_total($conn, $me);
    try {
        $counts['notifications'] = bl_notifications_total($conn, $role, (int) $me['id']);
    } catch (mysqli_sql_exception $error) {
        // Installations without the learning migrations still show message and directory counts.
        $counts['notifications'] = null;
    }
    if ($role === 'teacher') {
        require_once __DIR__.'/backend_security.php';
        require_once dirname(__DIR__).'/app/Learning/SubmissionReview.php';
        try {
            $counts['reviews'] = bl_review_total($conn,(int)$me['id']);
        } catch (mysqli_sql_exception $error) {
            $counts['reviews'] = null;
        }
        $counts['students'] = (int) $conn->execute_query(
            'SELECT COUNT(DISTINCT u.id)'.BL_BACKEND_DIRECTORY_SCOPE, [(int) $me['id']]
        )->fetch_row()[0];
        $counts['announcements'] = (int) $conn->query('SELECT COUNT(*) FROM announcements')->fetch_row()[0];
    }
}

header('Content-Type: application/json; charset=UTF-8');
echo json_encode($counts);
