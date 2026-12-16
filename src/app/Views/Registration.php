<?php
if (!isset($registrationRole) || !in_array($registrationRole, ['student', 'teacher'], true) || !function_exists('bl_auth_csrf')) {
    http_response_code(403);
    exit('Forbidden');
}
require_once __DIR__.'/PortalChrome.php';
$teacher = $registrationRole === 'teacher';
$title = $teacher ? 'Create a teacher account' : 'Create a student account';
$signIn = $teacher ? 'teacher_login.php' : 'login.php';
$notice = $_SESSION['bl_reg_notice'] ?? '';
unset($_SESSION['bl_reg_notice']);
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $title ?> | BlueLearn</title>
    <link rel="stylesheet" href="../css/bluelearn-ui.css">
    <link rel="stylesheet" href="../css/visual-system.css">
    <link rel="stylesheet" href="../css/registration.css">
    <script src="../js/account-entry.js" defer></script>
    <?php if ($teacher): ?><script src="../js/birth-date-age.js" defer></script><?php endif; ?>
</head>
<body class="bl-ui bl-account-entry">
<a class="bl-skip" href="#main">Skip to registration</a>
<?php bl_visual_entry_header($signIn); ?>
<main id="main" tabindex="-1" class="bl-account-main<?= $teacher ? ' bl-account-main-wide' : '' ?>">
    <section class="bl-card bl-entry-card" aria-labelledby="register-heading">
        <header class="bl-entry-intro">
            <h1 id="register-heading"><?= $title ?></h1>
            <p class="bl-muted">Use an email address you can access. BlueLearn sends a code to verify it.</p>
        </header>

        <?php if ($notice !== ''): ?><p class="bl-notice bl-entry-alert" role="alert"><?= bl_reg_html($notice) ?></p><?php endif; ?>

        <form method="post" id="loginForm" action="send_verification_code.php" data-bl-registration>
            <input type="hidden" name="csrf_token" value="<?= bl_reg_html(bl_auth_csrf()) ?>">
            <?php if ($teacher): ?>
                <fieldset class="bl-entry-section">
                    <legend>Personal information</legend>
                    <div class="bl-entry-fields bl-entry-fields-three">
                        <div class="bl-field"><label for="fname">First name</label><input id="fname" name="fname" autocomplete="given-name" maxlength="50" required></div>
                        <div class="bl-field"><label for="mname">Middle name</label><input id="mname" name="mname" autocomplete="additional-name" maxlength="50" required></div>
                        <div class="bl-field"><label for="lname">Last name</label><input id="lname" name="lname" autocomplete="family-name" maxlength="50" required></div>
                        <div class="bl-field"><label for="birth_date">Date of birth</label><input id="birth_date" name="birth_date" type="date" autocomplete="bday" min="1900-01-01" max="<?= date('Y-m-d') ?>" required></div>
                        <div class="bl-field"><label for="age">Age</label><input id="age" type="text" placeholder="—" readonly data-bl-age></div>
                        <div class="bl-field"><label for="gender">Sex</label><select id="gender" name="gender"><option value="N/A">Prefer not to say</option><option value="Male">Male</option><option value="Female">Female</option></select></div>
                        <div class="bl-field bl-entry-span"><label for="phone">Phone number</label><input id="phone" name="phone" type="tel" autocomplete="tel" pattern="\+?(?:[0-9] *){7,15}" aria-describedby="phone-hint" required><small id="phone-hint" class="bl-muted">Enter 7 to 15 digits. An initial + and spaces are allowed.</small></div>
                    </div>
                </fieldset>
            <?php endif; ?>
            <fieldset class="bl-entry-section">
                <legend>Account information</legend>
                <div class="bl-entry-fields">
                    <div class="bl-field">
                        <label for="username">Username</label>
                        <input type="text" name="username" id="username" autocomplete="username" autocapitalize="none" spellcheck="false" minlength="3" maxlength="50" pattern="[A-Za-z0-9_.\-]{3,50}" aria-describedby="username-hint" required>
                        <small id="username-hint" class="bl-muted">3 to 50 letters, numbers, dots, hyphens or underscores.</small>
                    </div>
                    <div class="bl-field">
                        <label for="email">Email address</label>
                        <input type="email" name="email" id="email" autocomplete="email" maxlength="50" required>
                    </div>
                    <div class="bl-field">
                        <label for="password">Password</label>
                        <input type="password" name="password" id="password" autocomplete="new-password" minlength="8" maxlength="72" pattern="(?=.*[A-Za-z])(?=.*[0-9]).{8,72}" aria-describedby="password-hint" required>
                        <small id="password-hint" class="bl-muted">At least 8 characters, including a letter and a number.</small>
                    </div>
                    <div class="bl-field">
                        <label for="c_password">Confirm password</label>
                        <input type="password" name="c_password" id="c_password" autocomplete="new-password" maxlength="72" aria-describedby="password-match-error" required>
                        <small id="password-match-error" class="bl-entry-error" hidden>Passwords do not match.</small>
                    </div>
                </div>
                <label class="bl-v-checkbox bl-entry-show" for="show" hidden><input id="show" type="checkbox"> Show passwords</label>
            </fieldset>
            <input type="hidden" name="select_role" id="select_role" value="<?= $registrationRole ?>">
            <div class="bl-actions bl-entry-actions">
                <button class="bl-button" type="submit" name="register" id="register" value="1">Create account</button>
                <a class="bl-button bl-button-secondary" href="<?= $teacher ? $signIn : 'index.php' ?>">Cancel</a>
            </div>
        </form>
        <div class="bl-entry-next"><span>Already registered?</span> <a href="verify_email.php">Verify your email</a></div>
    </section>
</main>
</body>
</html>
