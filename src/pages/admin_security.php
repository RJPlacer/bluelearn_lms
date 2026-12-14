<?php
require_once dirname(__DIR__).'/app/Support/Http.php';
require_once __DIR__ . '/auth_security.php';
function bl_admin_e($v): string { return bl_http_escape($v); }
function bl_admin_abort(int $status, string $message): void { bl_http_abort($status, $message); }
function bl_admin_post(): void {
    if (($_SERVER['REQUEST_METHOD']??'')!=='POST') { header('Allow: POST'); bl_admin_abort(405,'POST required.'); }
    bl_auth_check_csrf();
}
function bl_admin_guard(mysqli $conn): array {
    bl_auth_session();
    $a=$_SESSION['bl_admin']??null; $now=time();
    if (isset($_SESSION['role']) || !is_array($a) || empty($a['id']) || empty($a['fingerprint']) || empty($a['issued']) || empty($a['last']) || $now-$a['last']>=1800 || $now-$a['issued']>=28800 || $a['issued']>$now || $a['last']>$now) {
        unset($_SESSION['bl_admin']);
        if (($_SERVER['REQUEST_METHOD']??'')==='GET') bl_auth_redirect('admin_login.php');
        bl_admin_abort(403,'Administrator authentication required.');
    }
    $id=(int)$a['id'];
    $st=$conn->prepare('SELECT id,username,password,login_ready FROM admin_account WHERE id=?');
    $st->bind_param('i',$id);$st->execute();$row=$st->get_result()->fetch_assoc();$st->close();
    if (!$row || !(int)$row['login_ready'] || !hash_equals($a['fingerprint'],hash('sha256',$row['password']))) {
        unset($_SESSION['bl_admin']);bl_admin_abort(403,'Administrator session expired. Sign in again.');
    }
    $_SESSION['bl_admin']['last']=$now;unset($row['password']);return $row;
}
function bl_admin_id($value): int {
    if (!is_string($value) && !is_int($value)) bl_admin_abort(400,'Invalid ID.');
    $id=filter_var($value,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>2147483647]]);
    if ($id===false) bl_admin_abort(400,'Invalid ID.'); return $id;
}
function bl_admin_color($value): string {
    if (!is_string($value) || !preg_match('/^#[0-9a-fA-F]{6}$/D',$value)) bl_admin_abort(400,'Use six-digit hexadecimal colors.');
    return $value;
}
function bl_admin_token(): string { return '<input type="hidden" name="csrf_token" value="'.bl_admin_e(bl_auth_csrf()).'">'; }
function bl_admin_notice(string $message): void { $_SESSION['bl_admin_notice']=$message;bl_auth_redirect('admin_dashboard.php'); }
function bl_admin_log(int $id,string $action,int $target=0): void { error_log('BlueLearn administrator id='.$id.' action='.$action.' target='.$target); }
function bl_admin_header(string $title): void { ?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?= bl_admin_e($title) ?> | BlueLearn</title><style>
*{box-sizing:border-box}body{margin:0;background:#f4f7fb;color:#172b47;font:16px Arial,sans-serif}header{background:#01377d;color:white;padding:1rem 2rem}main{max-width:1050px;margin:2rem auto;padding:0 1rem}section{background:white;border:1px solid #d7e1ee;border-radius:8px;padding:1.2rem;margin-bottom:1rem}label{display:block;margin:.7rem 0}input,select,button{font:inherit;padding:.55rem;border:1px solid #aebed0;border-radius:4px}button{background:#01377d;color:white;cursor:pointer}a{color:#01377d}header a{color:white}table{width:100%;border-collapse:collapse}td,th{text-align:left;padding:.6rem;border-bottom:1px solid #ddd}form.inline{display:inline-block}input[type=color]{width:90px;height:42px}.scroll{overflow:auto}.notice{background:#e7f2ff;padding:1rem}.danger{background:#a12635}.muted{color:#52647b}h1{margin:0}</style><link rel="stylesheet" href="../css/b8-responsive.css">
</head><body class="bl-b8-admin"><header><h1>BlueLearn / <?= bl_admin_e($title) ?></h1></header><main><?php }
function bl_admin_footer(): void { echo '</main></body></html>'; }
