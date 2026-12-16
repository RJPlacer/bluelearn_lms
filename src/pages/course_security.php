<?php
require_once dirname(__DIR__).'/app/Learning/ActivityTiming.php';
require_once dirname(__DIR__).'/app/Support/Http.php';
require_once __DIR__ . '/auth_security.php';
require_once __DIR__ . '/private_attachment_storage.php';
function bl_course_abort(int $status, string $message): void { bl_http_abort($status, $message); }
function bl_course_id($value): int {
    if ((!is_string($value) && !is_int($value)) || !preg_match('/^[1-9][0-9]{0,9}$/D', (string)$value) || (float)$value > 2147483647) {
        bl_course_abort(400, 'Invalid record ID.');
    }
    return (int)$value;
}
function bl_course_context(): int {
    return bl_course_id($_POST['course_id'] ?? $_GET['course_id'] ?? $_SESSION['course_id'] ?? null);
}
function bl_course_owner(mysqli $conn, int $course, int $teacher, bool $lock=false): array {
    $stmt=$conn->prepare('SELECT id,teacher_id,course_name,course_description,archived_at FROM courses WHERE id=? AND teacher_id=?'.($lock?' AND archived_at IS NULL FOR UPDATE':''));
    $stmt->bind_param('ii',$course,$teacher); $stmt->execute(); $row=$stmt->get_result()->fetch_assoc(); $stmt->close();
    if (!$row) { bl_course_abort(403,'Course unavailable or not owned by your account.'); }
    return $row;
}
function bl_course_member(mysqli $conn, int $course, int $student): void {
    $stmt=$conn->prepare('SELECT c.id FROM courses c JOIN enrolled_course e ON e.course_id=c.id WHERE c.id=? AND e.user_id=? LIMIT 1');
    $stmt->bind_param('ii',$course,$student); $stmt->execute(); $row=$stmt->get_result()->fetch_assoc(); $stmt->close();
    if (!$row) { bl_course_abort(403,'You are not enrolled in this course.'); }
}
function bl_course_post(): void {
    if (($_SERVER['REQUEST_METHOD']??'')!=='POST') { header('Allow: POST'); bl_course_abort(405,'POST required.'); }
    bl_auth_check_csrf();
}
function bl_course_notice(string $text): void { $_SESSION['bl_course_notice']=$text; }
function bl_course_notice_html(): void {
    if (isset($_SESSION['bl_course_notice'])) { echo '<p role="status" style="padding:0.75rem">'.htmlspecialchars($_SESSION['bl_course_notice'],ENT_QUOTES,'UTF-8').'</p>'; unset($_SESSION['bl_course_notice']); }
}
function bl_course_text(string $key,int $max): string {
    $s=trim(bl_auth_post($key));
    if ($s==='' || strlen($s)>$max || str_contains($s,"\0")) { bl_course_abort(422,'Invalid or missing text field.'); }
    return $s;
}
function bl_lesson_deadline(string $key): ?string {
    try {
        return bl_activity_deadline($_POST[$key]??'');
    } catch (DomainException $error) {
        bl_course_abort(422,$error->getMessage());
    }
}

function bl_course_duration(): ?int {
    try {
        return bl_activity_minutes($_POST['duration_minutes']??'');
    } catch (DomainException $error) {
        bl_course_abort(422,$error->getMessage());
    }
}
function bl_lesson_file(): ?string {
    return bl_private_upload('lesson_file','lesson_uploads',false);
}
function bl_lesson_discard(?string $file): void {
    bl_private_discard($file,'lesson_uploads');
}
