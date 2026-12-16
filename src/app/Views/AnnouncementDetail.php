<?php $e = 'bl_announce_escape'; ?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Announcement | BlueLearn</title><link rel="stylesheet" href="../css/bluelearn-ui.css"><link rel="stylesheet" href="../css/portal-overview.css"><link rel="stylesheet" href="../css/visual-system.css"><script src="../js/visual-system.js" defer></script></head>
<body class="bl-ui bl-portal"><?php require __DIR__.'/LearningNavigation.php'; ?>
<main id="main" tabindex="-1" class="bl-portal-content">
<p><a href="<?= $teacher?'teacher_notifications.php':'student_notifications.php' ?>">Notifications</a></p>
<article class="bl-card"><h1><?= $e($announcement['title']) ?></h1><time><?= $e($announcement['created_at']) ?></time>
<p style="white-space:pre-wrap;overflow-wrap:anywhere"><?= $e($announcement['content']) ?></p></article>
</main></div></div></body></html>
