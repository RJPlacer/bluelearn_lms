<?php
if (!isset($notificationRole) || !in_array($notificationRole,['student','teacher'],true)) {
    http_response_code(403);
    exit('Forbidden');
}
require_once dirname(__DIR__,2).'/pages/course_security.php';
require_once __DIR__.'/Notifications.php';
require_once __DIR__.'/Modules.php';
bl_auth_session();
require dirname(__DIR__,2).'/pages/connection.php';
$me = bl_session_guard($conn,$notificationRole);
$uid = (int)$me['id'];
$teacher = $notificationRole === 'teacher';
$route = $notificationRole.'_notifications.php';
header('Cache-Control: private, no-store');
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$filters = ['all'=>'All notices','unread'=>'Unread','upcoming'=>'Upcoming deadlines','past'=>'Past deadlines','updates'=>'Updates'];
$filter = is_string($_GET['filter']??null) && isset($filters[$_GET['filter']]) ? $_GET['filter'] : 'all';
$page = bl_modules_page($_GET['page']??null);
try {
    if ($method === 'POST') {
        bl_course_post();
        $action = bl_auth_post('action');
        $scope = bl_notice_scope($notificationRole);
        if ($action === 'read_all') {
            $boundary = filter_var($_POST['through'] ?? null,FILTER_VALIDATE_INT,['options'=>['min_range'=>0]]);
            if ($boundary === false || $boundary === null) bl_course_abort(400,'Invalid notification boundary.');
            [$tables,$where] = explode(' WHERE n.recipient_id=?',$scope,2);
            $conn->execute_query('UPDATE '.substr($tables,6).' SET n.read_at=NOW() WHERE n.recipient_id=?'.
                $where.' AND n.read_at IS NULL AND n.id<=?',[$uid,$boundary]);
            bl_auth_redirect($route.'?'.http_build_query(['filter'=>$filter,'page'=>$page]));
        }
        if ($action !== 'open') bl_course_abort(400,'Unknown notification action.');
        $id = filter_var($_POST['notice_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
        if (!$id) bl_course_abort(400,'Invalid notice.');

        $notice = $conn->execute_query('SELECT n.*'.$scope.' AND n.id=?',[$uid,$id])->fetch_assoc();
        if (!$notice) bl_course_abort(404,'Notification unavailable.');
        $conn->execute_query('UPDATE portal_notices SET read_at=COALESCE(read_at,NOW()) WHERE id=? AND recipient_id=?',[$id,$uid]);
        bl_auth_redirect(bl_notice_target($notice+['role'=>$notificationRole]));
    }
    if ($method !== 'GET') {
        header('Allow: GET, POST');
        bl_course_abort(405,'GET or POST required.');
    }
    bl_notice_reminders($conn,$notificationRole,$uid);
    $now = bl_notifications_db_now($conn);
    $rows = bl_notice_rows($conn,$notificationRole,$uid,$filter,$page);
    $more = count($rows)>30 && $page<10000;
    $rows = array_slice($rows,0,30);
    $through = (int)$conn->execute_query('SELECT MAX(id) FROM portal_notices WHERE recipient_id=?',[$uid])->fetch_row()[0];
} catch (Throwable $error) {
    error_log('BlueLearn: notification workspace unavailable');
    bl_course_abort(503,'Notifications temporarily unavailable. Verify migration 011.');
}
require dirname(__DIR__).'/Views/LearningNotifications.php';
