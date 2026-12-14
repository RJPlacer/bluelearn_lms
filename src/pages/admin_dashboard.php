<?php
require_once __DIR__ . '/admin_security.php';bl_auth_session();require __DIR__ . '/connection.php';$admin=bl_admin_guard($conn);$aid=(int)$admin['id'];
if(($_SERVER['REQUEST_METHOD']??'')==='POST'){
    bl_admin_post();$action=bl_auth_post('action');
    if($action==='logout'){bl_admin_log($aid,'logout');$_SESSION=[];session_regenerate_id(true);session_destroy();bl_auth_redirect('admin_login.php');}
    if(!in_array($action,['block','unblock','auto_slide'],true))bl_admin_abort(400,'Unknown action.');
    try{
        if($action==='auto_slide'){
            $auto=bl_auth_post('auto_slide');if(!in_array($auto,['0','1'],true))bl_admin_abort(400,'Invalid slideshow setting.');
            $v=(int)$auto;$st=$conn->prepare('UPDATE system_design SET is_auto_slide=? WHERE id=2');$st->bind_param('i',$v);$st->execute();$st->close();bl_admin_log($aid,$action);bl_admin_notice('Slideshow setting saved.');
        }
        $id=bl_admin_id($_POST['user_id']??null);$blocked=$action==='block'?1:0;$status=$blocked?'blocked':'unblocked';
        $st=$conn->prepare('UPDATE users SET is_blocked=?,status=?,failed_attempts=0,last_failed=NULL WHERE id=? AND role IN (\'student\',\'teacher\')');$st->bind_param('isi',$blocked,$status,$id);$st->execute();$st->close();bl_admin_log($aid,$action,$id);bl_admin_notice('Account restriction updated.');
    }catch(Throwable $e){error_log('BlueLearn administrator operation failed');bl_admin_abort(503,'Operation unavailable.');}
}
if(($_SERVER['REQUEST_METHOD']??'')!=='GET')bl_admin_abort(405,'Method not allowed.');
$q=trim(is_string($_GET['q']??null)?$_GET['q']:'');$q=substr($q,0,50);$like='%'.$q.'%';
$page=filter_var($_GET['page']??1,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>1000000]])?:1;$offset=($page-1)*50;
$st=$conn->prepare('SELECT id,username,role,is_verified,is_blocked FROM users WHERE username LIKE ? ORDER BY id LIMIT 51 OFFSET ?');$st->bind_param('si',$like,$offset);$st->execute();$users=$st->get_result()->fetch_all(MYSQLI_ASSOC);$st->close();$more=count($users)>50;if($more)array_pop($users);
$design=$conn->query('SELECT header_bg,left_menu_bg,right_menu_bg,body_bg,title_color,font_color,right_font_color,is_auto_slide FROM system_design WHERE id=2')->fetch_assoc()??[];
$notice=$_SESSION['bl_admin_notice']??'';unset($_SESSION['bl_admin_notice']);
bl_admin_header('Administration'); ?>
<section><p>Signed in as <strong><?= bl_admin_e($admin['username']) ?></strong></p><form class="inline" method="post"><?= bl_admin_token() ?><button name="action" value="logout">Sign out</button></form> <a href="index.php">Public site</a></section>
<?php if($notice): ?><p class="notice" role="status"><?= bl_admin_e($notice) ?></p><?php endif; ?>
<section><h2>Account management</h2><p class="muted">Blocking revokes access to protected routes; it does not delete account records.</p>
<form method="get"><label>Search username <input name="q" value="<?= bl_admin_e($q) ?>" maxlength="50"></label><button>Search</button></form>
<div class="scroll"><table><thead><tr><th>ID</th><th>Username</th><th>Role</th><th>Verified</th><th>Status</th><th>Action</th></tr></thead><tbody>
<?php foreach($users as $row): ?><tr><td><?= (int)$row['id'] ?></td><td><?= bl_admin_e($row['username']) ?></td><td><?= bl_admin_e($row['role']) ?></td><td><?= $row['is_verified']?'Yes':'No' ?></td><td><?= $row['is_blocked']?'Blocked':'Unblocked' ?></td><td><form method="post" onsubmit="return confirm('Change account restriction?')"><?= bl_admin_token() ?><input type="hidden" name="user_id" value="<?= (int)$row['id'] ?>"><button name="action" value="<?= $row['is_blocked']?'unblock':'block' ?>"><?= $row['is_blocked']?'Unblock':'Block' ?></button></form></td></tr><?php endforeach; ?>
<?php if(!$users): ?><tr><td colspan="6">No accounts found.</td></tr><?php endif; ?></tbody></table></div><p><?php if($page>1): ?><a href="?<?= bl_admin_e(http_build_query(['q'=>$q,'page'=>$page-1])) ?>">Previous</a> <?php endif; ?> Page <?= $page ?> <?php if($more): ?><a href="?<?= bl_admin_e(http_build_query(['q'=>$q,'page'=>$page+1])) ?>">Next</a><?php endif; ?></p></section>
<section><h2>System appearance</h2><?php if($design): ?><form method="post" action="update_design.php"><?= bl_admin_token() ?>
<?php foreach(['header_bg','left_menu_bg','right_menu_bg','body_bg','title_color','font_color','right_font_color'] as $key): $color=$design[$key]??'';if(!preg_match('/^#[a-fA-F0-9]{6}$/D',$color))$color='#ffffff'; ?><label><?= bl_admin_e(ucwords(str_replace('_',' ',$key))) ?> <input type="color" name="<?= $key ?>" value="<?= bl_admin_e($color) ?>"></label><?php endforeach; ?><button>Save colors</button></form>
<form method="post" action="update_system_design.php" onsubmit="return confirm('Restore original system colors?')"><?= bl_admin_token() ?><button>Restore defaults</button></form>
<form method="post"><?= bl_admin_token() ?><label>Automatic slideshow <select name="auto_slide"><option value="0" <?= !$design['is_auto_slide']?'selected':'' ?>>Off</option><option value="1" <?= $design['is_auto_slide']?'selected':'' ?>>On</option></select></label><button name="action" value="auto_slide">Save slideshow setting</button></form><?php else: ?><p>Design settings row not found.</p><?php endif; ?><p><a href="admin_branding.php">Manage logo and slideshow images</a></p></section>
<section><h2>Reports</h2><p>School-wide reports contain private data. Download only for an authorized purpose.</p><form method="post" action="print_reports.php"><?= bl_admin_token() ?><label>Report <select name="report_to_print"><option value="students">Students</option><option value="courses">Courses</option><option value="tasks">Tasks</option></select></label><button>Open PDF report</button></form></section><?php bl_admin_footer(); ?>
