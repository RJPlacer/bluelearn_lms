<?php
require_once dirname(__DIR__).'/app/Support/Frontend.php';
require_once dirname(__DIR__).'/app/Support/BirthDate.php';
// A1.2a: shared authentication helpers; no output before headers.
function bl_auth_session(): void {
    if (session_status() !== PHP_SESSION_ACTIVE) {
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
        session_set_cookie_params(['httponly' => true, 'secure' => $https, 'samesite' => 'Lax']);
        session_start();
    }
    if (!headers_sent()) { header('Cache-Control: no-store'); }
    if (isset($_SESSION['role'])) {
        $now = time();
        $issued = (int) ($_SESSION['bl_login_at'] ?? 0);
        $last = (int) ($_SESSION['bl_last_activity'] ?? 0);
        if (!$issued || !$last || $now - $last >= 1800 || $now - $issued >= 28800 || $issued > $now || $last > $now) {
            bl_session_clear();
        } else { $_SESSION['bl_last_activity'] = $now; }
    }
}
function bl_session_clear(): void {
    $_SESSION = [];
    if (session_status() === PHP_SESSION_ACTIVE && !headers_sent()) { session_regenerate_id(true); }
}
function bl_session_guard(mysqli $conn, ?string $required = null): array {
    $role = $_SESSION['role'] ?? '';
    $id = in_array($role, ['teacher','student'], true) ? bl_auth_id($role) : 0;
    if (!$id || empty($_SESSION['bl_password_fingerprint']) || empty($_SESSION['bl_login_at'])) {
        http_response_code(403); exit('Session unavailable or expired. Please sign in again.');
    }
    if ($required !== null && $role !== $required) { http_response_code(403); exit('Forbidden'); }
    static $checked = [];
    $key = $role . ':' . $id;
    if (isset($checked[$key])) { return $checked[$key]; }
    $stmt = $conn->prepare('SELECT id, username, email, password, role, is_verified, is_blocked, created_at, fname, mname, lname, number, gender, birth_date FROM users WHERE id = ? AND role = ?');
    $stmt->bind_param('is', $id, $role); $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc(); $stmt->close();
    if (!$row || !(int)$row['is_verified'] || (int)$row['is_blocked'] || !hash_equals($_SESSION['bl_password_fingerprint'], hash('sha256', $row['password']))) {
        bl_session_clear(); http_response_code(403); exit('Session no longer valid. Please sign in again.');
    }
    unset($row['password']);
    $row['age'] = bl_age_from_birth_date($row['birth_date']);
    if ($role === 'teacher') { $_SESSION['teacher_username'] = $row['username']; }
    else { $_SESSION['username'] = $row['username']; }
    return $checked[$key] = $row;
}
function bl_auth_csrf(): string {
    if (empty($_SESSION['bl_auth_csrf'])) { $_SESSION['bl_auth_csrf'] = bin2hex(random_bytes(32)); }
    return $_SESSION['bl_auth_csrf'];
}
function bl_auth_check_csrf(): void {
    $value = $_POST['csrf_token'] ?? null;
    if (!is_string($value) || !hash_equals(bl_auth_csrf(), $value)) {
        http_response_code(403); exit('Invalid request. Reload the form.');
    }
}
function bl_auth_post(string $name): string {
    $value = $_POST[$name] ?? '';
    return is_string($value) ? $value : '';
}
function bl_auth_redirect(string $page): void {
    header('Location: ' . $page, true, 303); exit;
}
function bl_auth_password_valid(string $password, string $confirmation): bool {
    // Existing UI requires 8 characters, a letter and a digit. Bcrypt has a 72-byte limit.
    return $password === $confirmation && strlen($password) >= 8 && strlen($password) <= 72
        && !str_contains($password, "\0") && preg_match('/[a-zA-Z]/', $password) && preg_match('/[0-9]/', $password);
}
function bl_auth_id(string $role): int {
    if (($_SESSION['role'] ?? '') !== $role) { return 0; }
    if ($role === 'teacher' && !empty($_SESSION['teacher_user_logged_in'])) { return (int) ($_SESSION['teacher_id'] ?? 0); }
    if ($role === 'student' && !empty($_SESSION['user_logged_in'])) { return (int) ($_SESSION['id'] ?? 0); }
    return 0;
}
function bl_auth_logo(mysqli $conn): string {
    return bl_ui_brand_url('logo');
}
function bl_recovery_clear(): void {
    unset($_SESSION['bl_reset'], $_SESSION['otp_verified'], $_SESSION['email'], $_SESSION['info']);
}
function bl_recovery_request(mysqli $conn, string $role, string $username, string $email): void {
    bl_recovery_clear();
    session_regenerate_id(true);
    $_SESSION['bl_reset'] = ['role' => $role, 'id' => 0, 'until' => time() + 900, 'tries' => 0];
    // Respond identically for missing accounts, invalid input, or throttled requests.
    if (time() - (int) ($_SESSION['bl_last_reset_request'] ?? 0) < 60) { return; }
    $_SESSION['bl_last_reset_request'] = time();
    if ($username === '' || strlen($username) > 50 || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 50) { return; }
    $stmt = $conn->prepare('SELECT id FROM users WHERE username = ? AND email = ? AND role = ? AND is_verified = 1 LIMIT 1');
    $stmt->bind_param('sss', $username, $email, $role); $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc(); $stmt->close();
    if (!$row) { return; }
    $id = (int) $row['id'];
    $code = bin2hex(random_bytes(32)); $digest = hash('sha256', $code);
    // Atomic account-level issuance cooldown (60 seconds of the 15-minute lifetime).
    $stmt = $conn->prepare("UPDATE users SET reset_token = ?, token_expiry = DATE_ADD(NOW(), INTERVAL 15 MINUTE) WHERE id = ? AND role = ? AND (token_expiry IS NULL OR token_expiry <= DATE_ADD(NOW(), INTERVAL 14 MINUTE))");
    $stmt->bind_param('sis', $digest, $id, $role); $stmt->execute();
    $issued = $stmt->affected_rows === 1; $stmt->close();
    $_SESSION['bl_reset']['id'] = $id;
    if (!$issued) { return; }
    try {
        $mail = require __DIR__ . '/mailer.php';
        $mail->addAddress($email);
        $mail->Subject = 'BlueLearn password reset code';
        $mail->Body = '<p>Copy this reset code into the BlueLearn recovery page in the same browser:</p><p><strong>' . $code . '</strong></p><p>Expires in 15 minutes. Ignore this email if you did not request it.</p>';
        $mail->AltBody = 'Reset code: ' . $code . ' (expires in 15 minutes).';
        $mail->send();
    } catch (Throwable $e) {
        error_log('BlueLearn: password recovery email failed');
        $stmt = $conn->prepare("UPDATE users SET reset_token = '', token_expiry = NULL WHERE id = ? AND reset_token = ?");
        $stmt->bind_param('is', $id, $digest); $stmt->execute(); $stmt->close();
    }
}
function bl_recovery_state(string $role): ?array {
    $state = $_SESSION['bl_reset'] ?? null;
    return is_array($state) && ($state['role'] ?? '') === $role && ($state['until'] ?? 0) >= time() ? $state : null;
}
function bl_recovery_verify(mysqli $conn, string $role, string $code): bool {
    $state = bl_recovery_state($role);
    if (!$state || ($state['tries'] ?? 0) >= 5) { return false; }
    $_SESSION['bl_reset']['tries']++;
    unset($_SESSION['bl_reset']['digest']);
    if (!preg_match('/\A[0-9a-f]{64}\z/D', $code) || empty($state['id'])) { return false; }
    $digest = hash('sha256', $code); $id = (int) $state['id'];
    $stmt = $conn->prepare('SELECT id FROM users WHERE id = ? AND role = ? AND reset_token = ? AND token_expiry > NOW() AND is_verified = 1');
    $stmt->bind_param('iss', $id, $role, $digest); $stmt->execute();
    $valid = (bool) $stmt->get_result()->fetch_assoc(); $stmt->close();
    if ($valid) { session_regenerate_id(true); $_SESSION['bl_reset']['digest'] = $digest; }
    return $valid;
}
function bl_recovery_finish(mysqli $conn, string $role, string $password): bool {
    $state = bl_recovery_state($role);
    if (!$state || empty($state['digest']) || empty($state['id'])) { return false; }
    $id = (int) $state['id']; $digest = $state['digest'];
    $hash = password_hash($password, PASSWORD_BCRYPT);
    // Atomic single-use consumption; never clear registration verification codes.
    $stmt = $conn->prepare("UPDATE users SET password = ?, reset_token = '', token_expiry = NULL, failed_attempts = 0 WHERE id = ? AND role = ? AND reset_token = ? AND token_expiry > NOW() AND is_verified = 1");
    $stmt->bind_param('siss', $hash, $id, $role, $digest); $stmt->execute();
    $ok = $stmt->affected_rows === 1; $stmt->close();
    bl_recovery_clear(); session_regenerate_id(true);
    return $ok;
}
