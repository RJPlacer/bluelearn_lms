<?php
require_once __DIR__ . '/registration_security.php';
bl_auth_session();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); header('Allow: POST'); exit; }
bl_auth_check_csrf();
require __DIR__ . '/connection.php';
$role = bl_auth_post('select_role');
$form = $role === 'teacher' ? 'teacher_registration.php' : 'registration.php';
function bl_reg_fail(string $form, string $message): void {
    $_SESSION['bl_reg_notice'] = $message; bl_auth_redirect($form);
}
if (!in_array($role, ['student', 'teacher'], true)) { http_response_code(400); exit('Invalid role.'); }
$username = trim(bl_auth_post('username')); $email = trim(bl_auth_post('email'));
$password = bl_auth_post('password'); $confirm = bl_auth_post('c_password');
if (!preg_match('/\A[A-Za-z0-9_.-]{3,50}\z/D', $username) || !bl_reg_credentials($username, $email) || !bl_auth_password_valid($password, $confirm)) {
    bl_reg_fail($form, 'Use a username of 3–50 letters, numbers, dots, hyphens or underscores, a valid email, and matching passwords of 8–72 bytes with a letter and digit.');
}
if (time() - (int)($_SESSION['bl_reg_last_submit'] ?? 0) < 15) { bl_reg_fail($form, 'Please wait briefly before trying again.'); }
$_SESSION['bl_reg_last_submit'] = time();
// Registration does not accept arbitrary files. Profile image upload is handled separately.
if (!empty($_FILES)) { bl_reg_fail($form, 'Register without a profile image. You can add one later.'); }
$fname = $mname = $lname = $phone = 'N/A'; $age = 0; $birth = null; $gender = 'N/A';
if ($role === 'teacher') {
    $fname = trim(bl_auth_post('fname')); $mname = trim(bl_auth_post('mname')); $lname = trim(bl_auth_post('lname'));
    $phone = preg_replace('/\s+/', '', trim(bl_auth_post('phone')));
    $birth = bl_auth_post('birth_date'); $gender = bl_auth_post('gender');
    $age = bl_age_from_birth_date($birth);
    foreach ([$fname, $mname, $lname] as $name) { if ($name === '' || strlen($name) > 50) { bl_reg_fail($form, 'Enter valid teacher name fields.'); } }
    if ($age === null || $age < 1 || $age > 120) {
        bl_reg_fail($form, 'Enter a date of birth that gives an age between 1 and 120.');
    }
    if (!preg_match('/\A\+?[0-9]{7,15}\z/D', $phone) || !in_array($gender, ['Male','Female','N/A'], true)) {
        bl_reg_fail($form, 'Enter valid teacher personal information.');
    }
    // Preserve existing self-registration policy; production teacher approval is a separate phase.
}
$hash = password_hash($password, PASSWORD_BCRYPT);
$code = bin2hex(random_bytes(32)); $digest = hash('sha256', $code);
try {
    $conn->begin_transaction();
    $stmt = $conn->prepare('INSERT INTO users (username,email,password,role,fname,mname,lname,birth_date,age,number,gender,verification_code,is_verified,code_created_at,reset_token) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,0,NOW(),\'\')');
    $stmt->bind_param('ssssssssisss', $username,$email,$hash,$role,$fname,$mname,$lname,$birth,$age,$phone,$gender,$digest);
    $stmt->execute(); $id = (int)$conn->insert_id; $stmt->close();
    $image = '../images/profile.webp';
    $stmt = $conn->prepare('INSERT INTO files (id,username_fk,image_location,role) VALUES (?,?,?,?)');
    $stmt->bind_param('isss', $id,$username,$image,$role); $stmt->execute(); $stmt->close();
    $conn->commit();
} catch (Throwable $e) {
    $conn->rollback(); error_log('BlueLearn: registration transaction failed');
    bl_reg_fail($form, 'Registration could not be completed. If already registered, use email verification to request a new code.');
}
bl_reg_email($email, $code);
$_SESSION['bl_reg_verify_notice'] = 'Check your email for a verification code. If it does not arrive, request a new code below after one minute.';
bl_auth_redirect('verify_email.php');
