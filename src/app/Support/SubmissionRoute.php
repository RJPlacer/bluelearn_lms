<?php
function bl_legacy_review_route(string $role, string $target, array $aliases): void
{
    require_once dirname(__DIR__,2).'/pages/course_security.php';
    bl_auth_session();
    require dirname(__DIR__,2).'/pages/connection.php';
    bl_session_guard($conn,$role);
    if (($_SERVER['REQUEST_METHOD']??'GET')!=='GET') bl_course_abort(410,'Use the current BlueLearn workflow.');
    $query = [];
    foreach ($aliases as $key=>$sources) {
        foreach ($sources as $source) {
            if (!isset($_GET[$source])) continue;
            $query[$key] = bl_course_id($_GET[$source]);
            break;
        }
    }
    if ($target==='review_submissions.php' && $query) $query['status']='all';
    bl_auth_redirect($target.($query?'?'.http_build_query($query):''));
}
