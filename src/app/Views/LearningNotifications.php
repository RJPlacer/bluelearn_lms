<?php
if (!isset($me,$notificationRole,$route,$teacher,$rows,$filter,$page,$more,$now) || ($me['role']??null)!==$notificationRole) {
    http_response_code(403);
    exit('Forbidden');
}
$e = static fn($x): string => htmlspecialchars((string)$x,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
$url = static fn($p) => $route.'?'.http_build_query(['filter'=>$filter,'page'=>$p]);
$token = $e(bl_auth_csrf());
$labels = ['submission'=>'Submission saved','receipt'=>'Submission receipt','result'=>'Score or feedback published',
    'task'=>'Task published','lesson'=>'Lesson published','quiz'=>'Quiz published','announcement'=>'Announcement posted',
    'task_deadline'=>'Task deadline changed','lesson_deadline'=>'Lesson deadline changed','quiz_deadline'=>'Quiz deadline changed',
    'task_due'=>'Task deadline reminder','lesson_due'=>'Lesson deadline reminder','quiz_due'=>'Quiz deadline reminder'];
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Notifications | BlueLearn</title><link rel="stylesheet" href="../css/bluelearn-ui.css"><link rel="stylesheet" href="../css/portal-overview.css"><link rel="stylesheet" href="../css/learning-notifications.css"><link rel="stylesheet" href="../css/visual-system.css"><script src="../js/visual-system.js" defer></script></head>
<body class="bl-ui bl-portal"><?php require __DIR__.'/LearningNavigation.php'; ?>
<main id="main" tabindex="-1" class="bl-portal-content bl-learning-notifications">
<h1>Notifications</h1><p id="notification-save-status" role="status"></p>
<div class="bl-actions"><span id="bl-notifications-updated" data-bl-live>Last updated <?= $e($now) ?></span>
<button type="button" class="bl-button bl-button-secondary" data-bl-refresh>Refresh now</button></div>
<form action="<?= $route ?>" method="get" class="bl-card bl-notification-filter">
<label for="filter">Show</label><select id="filter" name="filter"><?php foreach ($filters as $value=>$label): ?>
<option value="<?= $e($value) ?>" <?= $value===$filter?'selected':'' ?>><?= $e($label) ?></option><?php endforeach; ?></select>
<button class="bl-button">Apply filter</button></form>
<div id="bl-live-notifications" data-bl-live>
<form method="post" action="<?= $e($url($page)) ?>" data-bl-notice-read>
<input type="hidden" name="csrf_token" value="<?= $token ?>"><input type="hidden" name="through" value="<?= $through ?>">
<button class="bl-button bl-button-secondary" name="action" value="read_all">Mark all as read</button>
</form>
<section class="bl-portal-section" aria-label="<?= $e($filters[$filter]) ?>">
<?php if (!$rows): ?><p class="bl-card">No matching notices.</p><?php endif; ?>
<?php foreach ($rows as $notice): ?>
<article class="bl-card bl-notification">
<div><p class="bl-muted"><?= $e($notice['course_name']??'School announcements') ?></p>
<span class="bl-badge"><?= $e($labels[$notice['kind']]) ?></span>
<?php if ($notice['read_at']===null): ?><span class="bl-badge bl-badge-warn">Unread</span><?php endif; ?>
<h2><?= $e($notice['title']) ?></h2><?php if ($notice['student_name']): ?><p><?= $e($notice['student_name']) ?></p><?php endif; ?><p><?= $e($notice['created_at']) ?></p>
<?php if (in_array($notice['kind'],['task_deadline','lesson_deadline','task_due','lesson_due','quiz_deadline','quiz_due'],true)): ?>
<p><?= $notice['deadline'] ? 'Due '.$e($notice['deadline']) : 'No deadline' ?></p><?php endif; ?></div>
<form method="post" action="<?= $e($url($page)) ?>">
<input type="hidden" name="csrf_token" value="<?= $token ?>"><input type="hidden" name="notice_id" value="<?= (int)$notice['id'] ?>">
<button class="bl-button bl-button-secondary" name="action" value="open">Open <?= $e(strtolower($labels[$notice['kind']])) ?></button>
</form></article>
<?php endforeach; ?></section>
<nav class="bl-actions" aria-label="Notification pages"><?php if ($page>1): ?><a href="<?= $e($url($page-1)) ?>">Previous</a><?php endif; ?><span>Page <?= $page ?></span><?php if ($more): ?><a href="<?= $e($url($page+1)) ?>">Next</a><?php endif; ?></nav>
</div></main></div></div></body></html>
