<?php
require_once dirname(__DIR__).'/app/Support/Http.php';
require_once __DIR__ . '/auth_security.php';
function bl_admin_e($v): string { return bl_http_escape($v); }
function bl_admin_abort(int $status, string $message): void { bl_http_abort($status, $message); }
function bl_admin_post(): void {
    if (($_SERVER['REQUEST_METHOD']??'')!=='POST') { header('Allow: POST'); bl_admin_abort(405,'POST required.'); }
    bl_auth_check_csrf();
}
function bl_admin_guard(mysqli $conn, bool $touchSession = true): array {
    bl_auth_session();
    $a=$_SESSION['bl_admin']??null; $now=time();
    if (isset($_SESSION['role']) || !is_array($a) || empty($a['id']) || empty($a['fingerprint']) || empty($a['issued']) || empty($a['last']) || $now-$a['last']>=1800 || $now-$a['issued']>=28800 || $a['issued']>$now || $a['last']>$now) {
        unset($_SESSION['bl_admin']);
        if ($touchSession && ($_SERVER['REQUEST_METHOD']??'')==='GET') bl_auth_redirect('admin_login.php');
        bl_admin_abort(403,'Administrator authentication required.');
    }
    $id=(int)$a['id'];
    $st=$conn->prepare('SELECT id,username,password,login_ready FROM admin_account WHERE id=?');
    $st->bind_param('i',$id);$st->execute();$row=$st->get_result()->fetch_assoc();$st->close();
    if (!$row || !(int)$row['login_ready'] || !hash_equals($a['fingerprint'],hash('sha256',$row['password']))) {
        unset($_SESSION['bl_admin']);bl_admin_abort(403,'Administrator session expired. Sign in again.');
    }
    if ($touchSession) $_SESSION['bl_admin']['last']=$now;
    unset($row['password']);return $row;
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
function bl_admin_topbar(string $title, string $username): void {
    require_once dirname(__DIR__).'/app/Views/PortalChrome.php';
    ?>
    <header class="bl-admin-top">
        <span class="bl-muted">Administration / <?= bl_admin_e($title) ?></span>
        <div class="bl-actions">
            <?php if ($username !== ''): ?><span class="bl-admin-user"><?= bl_admin_e($username) ?></span><?php endif; ?>
            <form method="post" action="admin_dashboard.php"><?= bl_admin_token() ?><button class="bl-button bl-button-secondary" type="submit" name="action" value="logout"><?= bl_visual_icon('log-out') ?> Sign out</button></form>
        </div>
    </header>
    <?php
}
function bl_admin_header(string $title, string $username = ''): void {
    require_once dirname(__DIR__).'/app/Views/PortalChrome.php';
    // All call sites already execute their own role guard; this chooses presentation only.
    $teacher=$title==='Teacher preferences';
    $route=$teacher?'edit_customer_page.php':'admin_branding.php';
    ?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?= bl_admin_e($title) ?> | BlueLearn</title><link rel="stylesheet" href="../css/bluelearn-ui.css"><link rel="stylesheet" href="../css/<?= $teacher?'portal-overview':'admin-dashboard' ?>.css"><link rel="stylesheet" href="../css/b8-responsive.css"><link rel="stylesheet" href="../css/visual-system.css"><script src="../js/visual-system.js" defer></script></head>
<body class="bl-ui <?= $teacher?'bl-portal bl-v-simple-form bl-b8-admin':'bl-admin-dashboard bl-admin-branding' ?>"><a class="bl-skip" href="#main">Skip to content</a>
<div class="<?= $teacher?'bl-portal-layout':'bl-admin-layout' ?>"><?php bl_visual_sidebar($teacher?'teacher':'admin',$route); ?><div class="<?= $teacher?'bl-portal-main':'bl-admin-main' ?>"><?php if($teacher){bl_visual_topbar('teacher',$route,$username);}else{bl_admin_topbar($title,$username);} ?><main id="main" tabindex="-1" class="<?= $teacher?'bl-portal-content':'bl-admin-content' ?>"><h1><?= bl_admin_e($title) ?></h1><?php
}
function bl_admin_footer(): void {echo '</main></div></div></body></html>';}
