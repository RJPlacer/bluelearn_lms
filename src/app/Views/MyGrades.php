<?php
$e = static fn($value): string => htmlspecialchars((string)$value,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>My grades | BlueLearn</title><link rel="stylesheet" href="../css/bluelearn-ui.css"><link rel="stylesheet" href="../css/portal-overview.css"><link rel="stylesheet" href="../css/visual-system.css"><link rel="stylesheet" href="../css/teacher-pages.css"><script src="../js/visual-system.js" defer></script></head>
<body class="bl-ui bl-portal"><?php require __DIR__.'/LearningNavigation.php'; ?>
<main id="main" tabindex="-1" class="bl-portal-content">
<h1>My grades</h1>
<div class="bl-actions"><span id="results-updated" data-bl-live>Last updated <?= $e($now) ?></span>
<button type="button" class="bl-button bl-button-secondary" data-bl-refresh>Refresh now</button></div>
<?php if ($detail): ?><p><a href="<?= $route ?>">All grades</a></p><?php endif; ?>
<div class="bl-teacher-stack" id="student-results" data-bl-live>
<?php if ($detail): ?>
<section class="bl-card"><h2><?= $e($detail['task_name']) ?></h2>
<p><?= $e($detail['course_name']) ?></p>
<h3>Submission receipt</h3><p>Received <?= $e($detail['submitted_at']) ?></p>
<a href="download_attachment.php?kind=submission&amp;id=<?= $selected ?>">Download your submission</a>
<p>Score: <?= $e(bl_review_score_label(['submissions'=>$detail['copies'],'earned'=>$detail['grade'],'total_score'=>$detail['total_score']])) ?></p>
<h3>Feedback history</h3>
<?php if (!$history): ?><p>No feedback published yet.</p><?php endif; ?>
<?php foreach ($history as $entry): ?><article><time><?= $e($entry['created_at']) ?></time><p class="bl-review-text"><?= $e($entry['feedback_text']) ?></p></article><?php endforeach; ?>
</section>
<?php else: ?>
<section class="bl-card"><h2>Task scores</h2>
<?php if (!$scores->num_rows): ?><p>No published tasks in your courses.</p><?php endif; ?>
<div class="bl-grid"><?php while ($row=$scores->fetch_assoc()): ?><article class="bl-card">
<h3><a href="student_tasks.php?course_id=<?= (int)$row['course_id'] ?>#task-<?= (int)$row['task_id'] ?>"><?= $e($row['task_name']) ?></a></h3>
<p><?= $e($row['course_name']) ?> · <?= $e(bl_review_score_label($row)) ?></p>
<?php foreach ($byTask[(int)$row['task_id']]??[] as $index=>$id): ?>
<a href="<?= $route ?>?submission_id=<?= $id ?>">Receipt and feedback<?= $row['submissions']>1?' '.($index+1):'' ?></a>
<?php endforeach; ?></article><?php endwhile; ?></div></section>
<section class="bl-card"><h2>Final course grades</h2>
<?php if (!$finals): ?><p>No enrolled courses.</p><?php endif; ?>
<ul><?php foreach ($finals as $grade): ?><li><?= $e($grade['course_name']) ?> · <?= $grade['final_grade']===null?'Pending':$e($grade['final_grade']).'%' ?></li><?php endforeach; ?></ul>
<p class="bl-muted">A legacy final grade of zero can also indicate an ungraded course.</p></section>
<?php endif; ?>
</div></main></div></div></body></html>
