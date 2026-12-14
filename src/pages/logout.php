<?php
require_once __DIR__ . '/auth_security.php';
bl_auth_session();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    bl_auth_check_csrf();
    $_SESSION=[];
    $p=session_get_cookie_params();
    if (ini_get('session.use_cookies')) { setcookie(session_name(), '', ['expires'=>time()-3600,'path'=>$p['path'],'domain'=>$p['domain'],'secure'=>$p['secure'],'httponly'=>true,'samesite'=>'Lax']); }
    session_destroy(); bl_auth_redirect('index.php');
}
if ($_SERVER['REQUEST_METHOD'] !== 'GET') { http_response_code(405); header('Allow: GET, POST'); exit; }
$home=($_SESSION['role'] ?? '')==='teacher' ? 'teacher_home.php' : 'home.php';
if (!isset($_SESSION['role'])) { bl_auth_redirect('index.php'); }
?><!doctype html><html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Sign out | BlueLearn</title><body><main style="font:16px Arial;max-width:420px;margin:4rem auto;padding:1rem"><h1>Sign out of BlueLearn?</h1><form method="post" action="logout.php"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars(bl_auth_csrf(), ENT_QUOTES, 'UTF-8') ?>"><button type="submit">Sign out</button> <a href="<?= $home ?>">Cancel</a></form></main></body></html>
