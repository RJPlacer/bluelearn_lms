<?php
require_once __DIR__ . '/auth_security.php';
bl_auth_session();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); header('Allow: POST'); exit; }
bl_auth_check_csrf();
$role = $_SESSION['role'] ?? '';
$id = in_array($role, ['teacher', 'student'], true) ? bl_auth_id($role) : 0;
if (!$id) { http_response_code(403); exit('Forbidden'); }
require __DIR__ . '/connection.php';
bl_session_guard($conn);
$page = $role === 'teacher' ? 'create_new_password.php' : 'create_new_stud_pass.php';
$current = bl_auth_post('current_password'); $new = bl_auth_post('new_password');
$confirm = bl_auth_post('confirm_new_password');
$ok = false;
if (bl_auth_password_valid($new, $confirm) && strlen($current) <= 72 && !str_contains($current, "\0")) {
    $stmt = $conn->prepare('SELECT password FROM users WHERE id = ? AND role = ? AND is_verified = 1 AND is_blocked = 0');
    $stmt->bind_param('is', $id, $role); $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc(); $stmt->close();
    if ($row && password_verify($current, $row['password'])) {
        $hash = password_hash($new, PASSWORD_BCRYPT); $old = $row['password'];
        $stmt = $conn->prepare("UPDATE users SET password = ?, reset_token = '', token_expiry = NULL WHERE id = ? AND role = ? AND password = ?");
        $stmt->bind_param('siss', $hash, $id, $role, $old); $stmt->execute();
        $ok = $stmt->affected_rows === 1; $stmt->close();
    }
}
if ($ok) { $_SESSION['bl_password_fingerprint'] = hash('sha256', $hash); session_regenerate_id(true); unset($_SESSION['bl_auth_csrf']); }
$_SESSION['bl_change_notice'] = $ok ? 'Password changed successfully.' : 'Password not changed. Check the current password and password requirements.';
bl_auth_redirect($page);
