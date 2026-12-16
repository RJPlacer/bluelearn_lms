<?php
if(!isset($quizRole,$me,$route,$teacher)||($me['role']??null)!==$quizRole||!function_exists('bl_auth_csrf')){http_response_code(403);exit('Forbidden');}
$e=static fn($x)=>htmlspecialchars((string)$x,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
$timing ??= ['expires_at'=>null,'seconds_left'=>null];
$token=$e(bl_auth_csrf());$url=$route.($course!==null?'?course_id='.$course:'').($quiz!==null?'&quiz_id='.$quiz:'');
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Quizzes | BlueLearn</title><link rel="stylesheet" href="../css/bluelearn-ui.css"><link rel="stylesheet" href="../css/portal-overview.css"><link rel="stylesheet" href="../css/quiz-workspace.css"><link rel="stylesheet" href="../css/visual-system.css"><script src="../js/visual-system.js" defer></script><script src="../js/quiz-timer.js" defer></script></head><body class="bl-ui bl-portal"><a class="bl-skip" href="#main">Skip to content</a><div class="bl-portal-layout"><?php require_once __DIR__.'/PortalChrome.php'; bl_visual_sidebar($teacher?'teacher':'student',$route); ?><div class="bl-portal-main"><?php bl_visual_topbar($teacher?'teacher':'student',$route,(string)($me['username']??'Account')); ?><main id="main" tabindex="-1" class="bl-portal-content bl-quiz"><h1><?= $teacher?'Quizzes':'Online quizzes' ?></h1><?php if (!$teacher): ?><p class="bl-muted">Each correct answer earns one point. Quiz results are separate from course grades.</p><?php endif; ?><?php bl_course_notice_html(); ?>
<?php if($course===null): ?><section class="bl-card"><h2>Select a course</h2><?php if(!$courses): ?><p>No courses on this page.</p><?php endif; ?><div class="bl-grid bl-course-grid"><?php foreach($courses as $c): ?><a class="bl-card" href="<?= $route ?>?course_id=<?= (int)$c['id'] ?>"><?= $e($c['course_name']) ?> &rarr;</a><?php endforeach; ?></div><nav class="bl-actions" aria-label="Course pages"><?php if($page>1): ?><a href="?page=<?= $page-1 ?>">Previous</a><?php endif; ?> <span>Page <?= $page ?></span> <?php if($more): ?><a href="?page=<?= $page+1 ?>">Next</a><?php endif; ?></nav></section>
<?php elseif ($teacher): require __DIR__.'/TeacherQuizzes.php'; ?>
<?php else: ?><p><a href="<?= $route ?>">&larr; All courses</a></p><h2><?= $e($courseRow['course_name']) ?></h2>
<section class="bl-card"><h2>Quizzes</h2><?php if(!$quizzes): ?><p>No quizzes available.</p><?php endif; ?><ul class="bl-quiz-list"><?php foreach($quizzes as $q): ?><li><a href="<?= $route ?>?course_id=<?= $course ?>&amp;quiz_id=<?= (int)$q['id'] ?>"><?= $e($q['title']) ?></a><span class="bl-muted"><?= !empty($q['submitted_at'])?'Submitted':($q['closed']?'Deadline passed':'Available') ?>
<?php if ($q['deadline']): ?> · Due <?= $e($q['deadline']) ?><?php endif; ?>
<?php if ($q['duration_minutes']): ?> · <?= (int)$q['duration_minutes'] ?> min<?php endif; ?></span></li><?php endforeach; ?></ul></section>
<?php if($selected): ?><section class="bl-card"><h2><?= $e($selected['title']) ?></h2>
<p><?= empty($selected['deadline'])?'No deadline':'Due '.$e($selected['deadline']) ?> · <?= empty($selected['duration_minutes'])?'No time limit':(int)$selected['duration_minutes'].' minute time limit' ?></p>
<?php if($attempt): ?><p role="status">Submitted on <?= $e($attempt['submitted_at']) ?>.</p><?php if(($quizScore??null)===null): ?><p role="status">Score unavailable: the recorded answers require review. Contact your teacher.</p><?php else: ?><div class="bl-quiz-question"><h3>Your result</h3><p><strong><?= (int)$quizScore['points'] ?> / <?= (int)$quizScore['total'] ?></strong> correct answers</p><p>Score: <strong><?= (int)$quizScore['percent'] ?>%</strong></p><p class="bl-muted">This result does not change your course grade. Answer keys remain private.</p></div><?php endif; ?>
<?php elseif(!empty($courseRow['archived_at'])): ?><p>Archived course. New quiz submissions are closed.</p>
<?php elseif(!empty($selected['closed'])): ?><p role="status">The quiz deadline has passed.</p>
<?php elseif($timing['seconds_left']!==null && $timing['seconds_left']<=0): ?><p role="status">Time is up. The quiz can no longer accept answers.</p>
<?php elseif(!empty($selected['duration_minutes']) && $timing['expires_at']===null): ?>
    <p>Your time starts when you select Start quiz. Submit before the timer or the deadline ends, whichever comes first.</p>
    <form method="post" action="<?= $e($url) ?>">
        <input type="hidden" name="csrf_token" value="<?= $token ?>">
        <button class="bl-button" name="action" value="start">Start quiz</button>
    </form>
<?php elseif(!$questions||count($questions)>30): ?><p>This quiz is unavailable. Contact your teacher.</p>
<?php else: ?>
<form method="post" action="<?= $e($url) ?>" <?= $timing['seconds_left']===null?'':'data-quiz-seconds="'.(int)$timing['seconds_left'].'"' ?>>
    <input type="hidden" name="csrf_token" value="<?= $token ?>">
    <?php if ($timing['seconds_left']!==null): ?><p data-quiz-countdown role="timer"></p><p data-quiz-expired role="status" hidden>Time is up. The quiz can no longer accept answers.</p><?php endif; ?>
<?php foreach($questions as $i=>$q): ?><fieldset class="bl-quiz-question"><legend><?= $i+1 ?>. <?= $e($q['prompt']) ?></legend><?php foreach(['A','B','C','D'] as $key): ?><label class="bl-quiz-option"><input type="radio" name="answers[<?= (int)$q['id'] ?>]" value="<?= $key ?>" required> <span><?= $key ?>. <?= $e($q['option_'.strtolower($key)]) ?></span></label><?php endforeach; ?></fieldset><?php endforeach; ?><p><label><input type="checkbox" name="confirm_submit" value="1" required> I confirm my answers. Only one submission is allowed.</label></p><button class="bl-button" name="action" value="submit">Submit answers</button></form><?php endif; ?></section><?php endif; ?>
<?php endif; ?>
</main></div></div></body></html>
