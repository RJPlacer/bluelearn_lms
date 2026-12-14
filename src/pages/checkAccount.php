<?php
require_once __DIR__ . '/auth_security.php';
bl_auth_session();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); header('Allow: POST'); exit; }
bl_auth_check_csrf();
$portal = bl_auth_post('portal');
$page = $portal === 'teacher' ? 'teacher_login.php' : 'login.php';
function bl_login_fail(string $page): void {
    $_SESSION['bl_login_notice'] = 'Unable to sign in. Check your credentials, verification status, or try again later.';
    bl_auth_redirect($page);
}
if (!in_array($portal, ['student','teacher'], true)) { bl_login_fail($page); }
$now = time();
$attempts = array_values(array_filter($_SESSION['bl_login_attempts'] ?? [], static fn($t) => is_int($t) && $t > $now - 60));
if (count($attempts) >= 10) { bl_login_fail($page); }
$attempts[] = $now; $_SESSION['bl_login_attempts'] = $attempts;
$username = trim(bl_auth_post('username')); $password = bl_auth_post('password');
if ($username === '' || strlen($username)>50 || $password === '' || strlen($password)>72 || str_contains($password,"\0")) { bl_login_fail($page); }
require __DIR__ . '/connection.php';
$stmt = $conn->prepare('SELECT id, username, password, role, is_verified, is_blocked, (COALESCE(failed_attempts,0)>=5 AND last_failed > DATE_SUB(NOW(), INTERVAL 15 MINUTE)) AS throttled FROM users WHERE username = ?');
$stmt->bind_param('s',$username); $stmt->execute(); $user=$stmt->get_result()->fetch_assoc(); $stmt->close();
// A fixed, non-account bcrypt hash reduces obvious timing differences for unknown accounts.
$dummy = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';
$valid = password_verify($password, $user['password'] ?? $dummy);
if (!$user || $user['role'] !== $portal || (int)$user['is_blocked'] || !empty($user['throttled'])) { bl_login_fail($page); }
$id=(int)$user['id'];
if (!$valid) {
    $stmt=$conn->prepare('UPDATE users SET failed_attempts=CASE WHEN last_failed IS NULL OR last_failed <= DATE_SUB(NOW(), INTERVAL 15 MINUTE) THEN 1 ELSE COALESCE(failed_attempts,0)+1 END, last_failed=NOW() WHERE id=? AND is_blocked=0 AND (COALESCE(failed_attempts,0)<5 OR last_failed IS NULL OR last_failed <= DATE_SUB(NOW(), INTERVAL 15 MINUTE))');
    $stmt->bind_param('i',$id); $stmt->execute(); $stmt->close(); bl_login_fail($page);
}
if (!(int)$user['is_verified']) { bl_login_fail($page); }
$old=$user['password'];
$stmt=$conn->prepare('UPDATE users SET failed_attempts=0,last_failed=NULL WHERE id=? AND role=? AND password=? AND is_verified=1 AND is_blocked=0');
$stmt->bind_param('iss',$id,$portal,$old); $stmt->execute(); $stmt->close();
// Recheck account state after updating to avoid creating a session after a concurrent change.
$stmt=$conn->prepare('SELECT id FROM users WHERE id=? AND role=? AND password=? AND is_verified=1 AND is_blocked=0');
$stmt->bind_param('iss',$id,$portal,$old); $stmt->execute(); $active=$stmt->get_result()->fetch_assoc(); $stmt->close();
if (!$active) { bl_login_fail($page); }
session_regenerate_id(true);
$_SESSION=['role'=>$portal,'bl_login_at'=>$now,'bl_last_activity'=>$now,'bl_password_fingerprint'=>hash('sha256',$old)];
if ($portal==='teacher') { $_SESSION['teacher_id']=$id; $_SESSION['teacher_username']=$user['username']; $_SESSION['teacher_user_logged_in']=true; bl_auth_redirect('teacher_home.php'); }
$_SESSION['id']=$id; $_SESSION['username']=$user['username']; $_SESSION['user_logged_in']=true; bl_auth_redirect('home.php');
