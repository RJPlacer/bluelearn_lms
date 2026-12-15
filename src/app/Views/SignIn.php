<?php
// Shared sign-in presentation; existing role-specific controllers retain authentication logic.
if(!isset($loginRole)||!in_array($loginRole,['student','teacher','admin'],true)||!function_exists('bl_auth_csrf')){http_response_code(403);exit('Forbidden');}
$administrator=$loginRole==='admin';$teacher=$loginRole==='teacher';
$label=$administrator?'Administrator':($teacher?'Teacher':'Student');
$registration=$teacher?'teacher_registration.php':'registration.php';
$forgot=$teacher?'forgot_password.php':'student_forgot_password.php';
$notice=$administrator?($error??''):($_SESSION['bl_login_notice']??'');
if(!$administrator)unset($_SESSION['bl_login_notice']);
$e=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?= $label ?> sign in | BlueLearn</title><link rel="stylesheet" href="../css/bluelearn-ui.css"><link rel="stylesheet" href="../css/b8-responsive.css"><link rel="stylesheet" href="../css/visual-system.css"><script src="../js/visual-system.js" defer></script></head>
<body class="bl-ui bl-b8-auth bl-v-auth"><a class="bl-skip" href="#main">Skip to sign in</a>
<main class="bl-v-login" id="main">
<section class="bl-v-login-brand" aria-label="BlueLearn">
<a class="bl-brand" href="index.php"><img src="branding_image.php?kind=logo" alt=""><span>BlueLearn<small>Learning management system</small></span></a>
<div class="bl-v-login-story"><p class="bl-v-kicker"><?= $label ?> portal</p><h1><?= $administrator?'Manage your school.':($teacher?'Teach with clarity.':'Your learning, in one place.') ?></h1><p><?= $administrator?'Oversee authorized accounts, school appearance and reporting.':($teacher?'Organize lessons, guide students and review progress from your teaching workspace.':'Find your courses, keep track of deadlines and continue your learning.') ?></p></div>
<a href="index.php" class="bl-v-back">&larr; Back to homepage</a>
</section>
<section class="bl-v-login-form" aria-labelledby="sign-in-heading">
<div class="bl-v-login-form-inner"><p class="bl-v-kicker"><?= $label ?> access</p><h2 id="sign-in-heading">Sign in</h2><p class="bl-muted"><?= $administrator?'Use your activated administrator account.':'Enter your account details to continue.' ?></p>
<?php if($notice!==''): ?><p class="bl-notice" role="alert"><?= $e($notice) ?></p><?php endif; ?>
<form method="post" action="<?= $administrator?'admin_login.php':'checkAccount.php' ?>" id="loginForm">
<input type="hidden" name="csrf_token" value="<?= $e(bl_auth_csrf()) ?>">
<?php if(!$administrator): ?><input type="hidden" name="portal" value="<?= $loginRole ?>"><?php endif; ?>
<div class="bl-field"><label for="username">Username</label><input id="username" name="username" autocomplete="username" maxlength="50" required></div>
<div class="bl-field"><label for="password">Password</label><input id="password" name="password" type="password" autocomplete="current-password" required></div>
<div class="bl-v-form-options"><label class="bl-v-checkbox" for="show"><input id="show" type="checkbox" data-bl-show-password="password"> Show password</label><?php if(!$administrator): ?><a href="<?= $forgot ?>">Forgot password?</a><?php endif; ?></div>
<button type="submit" class="bl-button bl-v-submit" id="loginBtn"<?= $teacher?' name="teacher"':'' ?>>Sign in</button>
</form>
<?php if(!$administrator): ?><p class="bl-v-register">Don't have an account? <a href="<?= $registration ?>">Create an account</a></p><?php endif; ?>
<div class="bl-v-role-links"><span>Other portals</span><?php if($loginRole!=='student'): ?><a href="login.php">Student</a><?php endif;if($loginRole!=='teacher'): ?><a href="teacher_login.php">Teacher</a><?php endif;if($loginRole!=='admin'): ?><a href="admin_login.php">Administrator</a><?php endif; ?></div>
</div></section></main></body></html>
