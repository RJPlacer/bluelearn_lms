<?php
require_once __DIR__ . '/admin_security.php';
bl_auth_session();
require __DIR__ . '/connection.php';
$method=$_SERVER['REQUEST_METHOD']??'';$error='';
if ($method==='POST') {
    bl_admin_post();$now=time();
    $tries=array_values(array_filter($_SESSION['bl_admin_attempts']??[],static fn($t)=>is_int($t)&&$t>$now-60));
    if(count($tries)>=8) bl_admin_abort(429,'Too many requests. Try again later.');
    $tries[]=$now;$_SESSION['bl_admin_attempts']=$tries;
    $u=trim(bl_auth_post('username'));$p=bl_auth_post('password');
    $error='Unable to sign in. Check credentials or try again later.';
    if($u!==''&&strlen($u)<=50&&$p!==''&&strlen($p)<=72&&!str_contains($p,"\0")) {
        $st=$conn->prepare('SELECT id,password,login_ready,(failed_attempts>=5 AND last_failed>DATE_SUB(NOW(),INTERVAL 15 MINUTE)) AS throttled FROM admin_account WHERE username=?');
        $st->bind_param('s',$u);$st->execute();$row=$st->get_result()->fetch_assoc();$st->close();
        $dummy='$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';
        $valid=password_verify($p,$row['password']??$dummy);
        if($row && (int)$row['login_ready'] && !$row['throttled']) {
            $id=(int)$row['id'];$hash=$row['password'];
            if(!$valid) {
                $st=$conn->prepare('UPDATE admin_account SET failed_attempts=CASE WHEN last_failed IS NULL OR last_failed<=DATE_SUB(NOW(),INTERVAL 15 MINUTE) THEN 1 ELSE failed_attempts+1 END,last_failed=NOW() WHERE id=? AND password=? AND login_ready=1 AND (failed_attempts<5 OR last_failed IS NULL OR last_failed<=DATE_SUB(NOW(),INTERVAL 15 MINUTE))');
                $st->bind_param('is',$id,$hash);$st->execute();$st->close();
            } else {
                $st=$conn->prepare('UPDATE admin_account SET failed_attempts=0,last_failed=NULL WHERE id=? AND password=? AND login_ready=1 AND (failed_attempts<5 OR last_failed IS NULL OR last_failed<=DATE_SUB(NOW(),INTERVAL 15 MINUTE))');
                $st->bind_param('is',$id,$hash);$st->execute();$st->close();
                $st=$conn->prepare('SELECT id FROM admin_account WHERE id=? AND password=? AND login_ready=1 AND failed_attempts=0');
                $st->bind_param('is',$id,$hash);$st->execute();$ok=$st->get_result()->fetch_assoc();$st->close();
                if($ok){session_regenerate_id(true);$_SESSION=['bl_admin'=>['id'=>$id,'fingerprint'=>hash('sha256',$hash),'issued'=>$now,'last'=>$now]];bl_admin_log($id,'login');bl_auth_redirect('admin_dashboard.php');}
            }
        }
    }
} elseif($method!=='GET'){bl_admin_abort(405,'Method not allowed.');}
bl_admin_header('Administrator sign in'); ?>
<section style="max-width:440px;margin:auto"><p>Use an activated administrator account, not a teacher or student account.</p>
<?php if($error): ?><p role="alert"><?= bl_admin_e($error) ?></p><?php endif; ?>
<form method="post" action="admin_login.php"><?= bl_admin_token() ?>
<label>Username <input name="username" autocomplete="username" maxlength="50" required></label>
<label>Password <input type="password" name="password" autocomplete="current-password" required></label><button>Sign in</button></form>
<p><a href="index.php">Return to BlueLearn</a></p></section><?php bl_admin_footer(); ?>
