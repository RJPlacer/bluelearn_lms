<?php
require_once __DIR__ . '/auth_security.php';
function bl_reg_html(string $v): string { return htmlspecialchars($v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function bl_reg_email(string $email, string $code): bool {
    try {
        $mail = require __DIR__ . '/mailer.php';
        $mail->addAddress($email);
        $mail->Subject = 'BlueLearn email verification';
        $mail->Body = '<p>Open the BlueLearn email verification page and enter your username and email, then paste this code:</p><p><strong>' . $code . '</strong></p><p>Expires in 24 hours. Ignore this message if you did not register.</p>';
        $mail->AltBody = 'BlueLearn verification code: ' . $code . ' (expires in 24 hours).';
        $mail->send(); return true;
    } catch (Throwable $e) { error_log('BlueLearn: registration verification mail failed'); return false; }
}
function bl_reg_credentials(string $username, string $email): bool {
    return $username !== '' && strlen($username) <= 50 && !str_contains($username, "\0")
        && strlen($email) <= 50 && filter_var($email, FILTER_VALIDATE_EMAIL);
}
function bl_reg_birth_valid(string $s): bool {
    if (!preg_match('/\A(\d{4})-(\d{2})-(\d{2})\z/D', $s, $m)) { return false; }
    return checkdate((int)$m[2], (int)$m[3], (int)$m[1]) && $s <= date('Y-m-d') && $s >= '1900-01-01';
}
function bl_reg_resend(mysqli $conn, string $username, string $email): void {
    if (time() - (int)($_SESSION['bl_reg_last_resend'] ?? 0) < 60) { return; }
    $_SESSION['bl_reg_last_resend'] = time();
    if (!bl_reg_credentials($username, $email)) { return; }
    $code = bin2hex(random_bytes(32)); $digest = hash('sha256', $code);
    $stmt = $conn->prepare('UPDATE users SET verification_code = ?, code_created_at = NOW() WHERE username = ? AND email = ? AND is_verified = 0 AND code_created_at <= DATE_SUB(NOW(), INTERVAL 60 SECOND)');
    $stmt->bind_param('sss', $digest, $username, $email); $stmt->execute();
    $issued = $stmt->affected_rows === 1; $stmt->close();
    if ($issued) { bl_reg_email($email, $code); }
}
function bl_reg_verify(mysqli $conn, string $username, string $email, string $code): bool {
    if (!bl_reg_credentials($username, $email) || !preg_match('/\A[0-9a-f]{64}\z/D', $code)) { return false; }
    $digest = hash('sha256', $code);
    $stmt = $conn->prepare('UPDATE users SET is_verified = 1, verification_code = NULL WHERE username = ? AND email = ? AND verification_code = ? AND is_verified = 0 AND code_created_at BETWEEN DATE_SUB(NOW(), INTERVAL 24 HOUR) AND NOW()');
    $stmt->bind_param('sss', $username, $email, $digest); $stmt->execute();
    $ok = $stmt->affected_rows === 1; $stmt->close(); return $ok;
}
