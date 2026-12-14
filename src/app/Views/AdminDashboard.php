<?php
if (!isset($admin, $users, $design, $notice, $q, $page, $more) || !function_exists('bl_admin_token')) { http_response_code(403); exit('Forbidden'); }
// BlueLearn B2: presentation only. Included by the guarded administrator controller.
$visibleBlocked = count(array_filter($users, static fn($row) => (bool)$row['is_blocked']));
$visibleVerified = count(array_filter($users, static fn($row) => (bool)$row['is_verified']));
?>
<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Administration | BlueLearn</title><link rel="stylesheet" href="../css/bluelearn-ui.css"><link rel="stylesheet" href="../css/admin-dashboard.css"></head>
<body class="bl-ui bl-admin-dashboard">
<a class="bl-skip" href="#main">Skip to content</a>
<div class="bl-admin-layout">
<aside class="bl-admin-sidebar">
    <a class="bl-brand" href="admin_dashboard.php"><img src="branding_image.php?kind=logo" alt=""> <span>BlueLearn<small>Administration</small></span></a>
    <nav aria-label="Administration"><a href="admin_dashboard.php" aria-current="page">Overview</a><a href="#accounts">Accounts</a><a href="#appearance">System appearance</a><a href="admin_branding.php">Logo &amp; slideshow</a><a href="admin_reports.php">Reports &amp; analytics</a></nav>
    <a class="bl-public-link" href="index.php">View public website &rarr;</a>
</aside>
<div class="bl-admin-main">
<header class="bl-admin-top"><span class="bl-muted">Administration / Overview</span><div class="bl-actions"><span class="bl-admin-user"><?= bl_admin_e($admin['username']) ?></span><form method="post"><?= bl_admin_token() ?><button class="bl-button bl-button-secondary" type="submit" name="action" value="logout">Sign out</button></form></div></header>
<main id="main" tabindex="-1" class="bl-admin-content">
<div class="bl-admin-intro"><div><h1>Administrator dashboard</h1><p class="bl-muted">Manage account access, school appearance and authorized reports.</p></div><a href="admin_branding.php" class="bl-button bl-button-secondary">Manage branding</a></div>
<?php if($notice): ?><p class="bl-notice" role="status"><?= bl_admin_e($notice) ?></p><?php endif; ?>
<div class="bl-grid bl-admin-metrics" aria-label="Current account page summary">
<section class="bl-card"><h2>Accounts shown</h2><div class="bl-metric"><?= count($users) ?></div><p class="bl-muted">Current search and page only</p></section>
<section class="bl-card"><h2>Verified</h2><div class="bl-metric"><?= $visibleVerified ?></div><p class="bl-muted">Among accounts shown</p></section>
<section class="bl-card"><h2>Blocked</h2><div class="bl-metric"><?= $visibleBlocked ?></div><p class="bl-muted">Among accounts shown</p></section>
</div>
<section class="bl-card bl-admin-section" id="accounts"><div class="bl-admin-section-head"><div><h2>Account management</h2><p class="bl-muted">Blocking revokes access to protected routes without deleting records.</p></div><form method="get" class="bl-admin-search"><div class="bl-field"><label for="search-user">Search username</label><input id="search-user" name="q" value="<?= bl_admin_e($q) ?>" maxlength="50"></div><button class="bl-button" type="submit">Search</button><?php if($q!==''): ?><a class="bl-button bl-button-secondary" href="admin_dashboard.php">Clear</a><?php endif; ?></form></div>
<div class="bl-table-wrap" tabindex="0" role="region" aria-label="Accounts table"><table><caption class="bl-admin-sr">Accounts matching current search</caption><thead><tr><th scope="col">ID</th><th scope="col">Username</th><th scope="col">Role</th><th scope="col">Verified</th><th scope="col">Status</th><th scope="col">Action</th></tr></thead><tbody>
<?php foreach($users as $row): ?><tr><td><?= (int)$row['id'] ?></td><td class="bl-admin-name"><?= bl_admin_e($row['username']) ?></td><td><?= bl_admin_e($row['role']) ?></td><td><span class="bl-badge<?= $row['is_verified']?'':' bl-badge-warn' ?>"><?= $row['is_verified']?'Yes':'No' ?></span></td><td><span class="bl-badge<?= $row['is_blocked']?' bl-badge-warn':'' ?>"><?= $row['is_blocked']?'Blocked':'Unblocked' ?></span></td><td><form method="post" onsubmit="return confirm('Change account restriction?')"><?= bl_admin_token() ?><input type="hidden" name="user_id" value="<?= (int)$row['id'] ?>"><button type="submit" class="bl-button bl-button-secondary<?= $row['is_blocked']?'':' bl-admin-danger' ?>" name="action" value="<?= $row['is_blocked']?'unblock':'block' ?>"><?= $row['is_blocked']?'Unblock':'Block' ?></button></form></td></tr><?php endforeach; ?>
<?php if(!$users): ?><tr><td colspan="6">No accounts found.</td></tr><?php endif; ?></tbody></table></div>
<nav class="bl-admin-pagination" aria-label="Account pages"><?php if($page>1): ?><a class="bl-button bl-button-secondary" href="?<?= bl_admin_e(http_build_query(['q'=>$q,'page'=>$page-1])) ?>#accounts">Previous</a><?php endif; ?><span>Page <?= $page ?></span><?php if($more): ?><a class="bl-button bl-button-secondary" href="?<?= bl_admin_e(http_build_query(['q'=>$q,'page'=>$page+1])) ?>#accounts">Next</a><?php endif; ?></nav></section>
<div class="bl-admin-settings-grid">
<section class="bl-card bl-admin-section" id="appearance"><h2>System appearance</h2><p class="bl-muted">School-wide colors and slideshow preferences.</p>
<?php if($design): ?><form method="post" action="update_design.php"><?= bl_admin_token() ?><div class="bl-admin-color-grid">
<?php foreach(['header_bg','left_menu_bg','right_menu_bg','body_bg','title_color','font_color','right_font_color'] as $key): $color=$design[$key]??'';if(!preg_match('/^#[a-fA-F0-9]{6}$/D',$color))$color='#ffffff'; ?><label class="bl-admin-color" for="color-<?= $key ?>"><span><?= bl_admin_e(ucwords(str_replace('_',' ',$key))) ?></span><input id="color-<?= $key ?>" type="color" name="<?= $key ?>" value="<?= bl_admin_e($color) ?>"></label><?php endforeach; ?></div><button class="bl-button" type="submit">Save colors</button></form>
<form method="post" action="update_system_design.php" class="bl-admin-spaced" onsubmit="return confirm('Restore original system colors?')"><?= bl_admin_token() ?><button class="bl-button bl-button-secondary" type="submit">Restore defaults</button></form>
<form method="post" class="bl-admin-divider"><?= bl_admin_token() ?><div class="bl-field"><label for="auto-slide">Automatic slideshow</label><select id="auto-slide" name="auto_slide"><option value="0" <?= !$design['is_auto_slide']?'selected':'' ?>>Off</option><option value="1" <?= $design['is_auto_slide']?'selected':'' ?>>On</option></select></div><button class="bl-button" type="submit" name="action" value="auto_slide">Save slideshow setting</button></form><?php else: ?><p class="bl-notice">Design settings row not found.</p><?php endif; ?><p class="bl-admin-spaced"><a href="admin_branding.php">Manage logo and slideshow images &rarr;</a></p></section>
<section class="bl-card bl-admin-section" id="reports"><h2>Reports</h2><p class="bl-muted">Generate school-wide PDF reports for authorized purposes only.</p><p><a class="bl-button bl-button-secondary" href="admin_reports.php">Open reports &amp; analytics</a></p><form method="post" action="print_reports.php"><?= bl_admin_token() ?><div class="bl-field"><label for="report-type">Report type</label><select id="report-type" name="report_to_print"><option value="students">Students</option><option value="courses">Courses</option><option value="tasks">Tasks</option></select></div><button class="bl-button" type="submit">Open PDF report</button></form><div class="bl-notice bl-admin-spaced">Reports may contain confidential academic and personal information.</div></section>
</div>
<footer class="bl-admin-footer">BlueLearn LMS &middot; Administrator portal</footer>
</main></div></div></body></html>
