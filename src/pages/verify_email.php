<?php
require_once __DIR__.'/registration_security.php';
require_once dirname(__DIR__).'/app/Views/PortalChrome.php';
bl_auth_session();
$notice = $_SESSION['bl_reg_verify_notice'] ?? '';
$verified = ($_SESSION['bl_reg_verify_complete'] ?? false) === true;
unset($_SESSION['bl_reg_verify_notice'], $_SESSION['bl_reg_verify_complete']);
$username = '';
$email = '';
$error = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    bl_auth_check_csrf();
    require __DIR__.'/connection.php';
    $verified = false;
    $username = trim(bl_auth_post('username'));
    $email = trim(bl_auth_post('email'));
    $action = bl_auth_post('action');
    if ($action === 'resend') {
        bl_reg_resend($conn, $username, $email);
        $notice = 'If an unverified account matches, a code will be sent when eligible. Check your inbox or spam folder.';
    } elseif ($action === 'verify') {
        $code = trim(bl_auth_post('verification_code'));
        if (bl_reg_verify($conn, $username, $email, $code)) {
            session_regenerate_id(true);
            unset($_SESSION['bl_auth_csrf']);
            $_SESSION['bl_reg_verify_complete'] = true;
            bl_auth_redirect('verify_email.php');
        }
        $notice = 'Invalid or expired verification code. Check your details or request a new code.';
        $error = true;
    } else {
        http_response_code(400);
        exit('Invalid action.');
    }
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $verified ? 'Email verified' : 'Verify your email' ?> | BlueLearn</title>
    <link rel="stylesheet" href="../css/bluelearn-ui.css">
    <link rel="stylesheet" href="../css/visual-system.css">
    <link rel="stylesheet" href="../css/registration.css">
    <script src="../js/account-entry.js" defer></script>
</head>
<body class="bl-ui bl-account-entry">
<a class="bl-skip" href="#main">Skip to email verification</a>
<?php bl_visual_entry_header(); ?>
<main id="main" tabindex="-1" class="bl-account-main">
    <section class="bl-card bl-entry-card" aria-labelledby="verify-heading">
        <?php if ($verified): ?>
            <header class="bl-entry-intro">
                <span class="bl-entry-success" aria-hidden="true">&#10003;</span>
                <h1 id="verify-heading">Email verified</h1>
                <p class="bl-muted">Your account is ready. Sign in to your student or teacher portal.</p>
            </header>
            <div class="bl-actions bl-entry-actions">
                <a class="bl-button" href="login.php">Student sign in</a>
                <a class="bl-button bl-button-secondary" href="teacher_login.php">Teacher sign in</a>
            </div>
        <?php else: ?>
            <header class="bl-entry-intro">
                <h1 id="verify-heading">Verify your email</h1>
                <p class="bl-muted">Enter the username and email you registered with, then paste the verification code from your email.</p>
            </header>

            <?php if ($notice !== ''): ?><p class="bl-notice<?= $error ? ' bl-entry-alert' : '' ?>" role="<?= $error ? 'alert' : 'status' ?>"><?= bl_reg_html($notice) ?></p><?php endif; ?>

            <form action="verify_email.php" method="post" data-bl-verify-email>
                <input type="hidden" name="csrf_token" value="<?= bl_reg_html(bl_auth_csrf()) ?>">
                <div class="bl-entry-fields">
                    <div class="bl-field">
                        <label for="username">Username</label>
                        <input type="text" name="username" id="username" maxlength="50" autocomplete="username" autocapitalize="none" spellcheck="false" value="<?= bl_reg_html(mb_substr($username, 0, 50)) ?>" required>
                    </div>
                    <div class="bl-field">
                        <label for="email">Email address</label>
                        <input type="email" name="email" id="email" maxlength="50" autocomplete="email" value="<?= bl_reg_html(mb_substr($email, 0, 50)) ?>" required>
                    </div>
                    <div class="bl-field bl-entry-span">
                        <label for="verification_code">Verification code</label>
                        <input class="bl-entry-code" type="text" name="verification_code" id="verification_code" maxlength="128" pattern="\s*[0-9a-f]{64}\s*" autocomplete="one-time-code" autocapitalize="none" spellcheck="false" aria-describedby="verification-hint" required>
                        <small id="verification-hint" class="bl-muted">Paste the full 64-character code. It expires after 24 hours.</small>
                    </div>
                </div>
                <div class="bl-actions bl-entry-actions">
                    <button class="bl-button" type="submit" name="action" value="verify">Verify email</button>
                    <button class="bl-button bl-button-secondary" type="submit" name="action" value="resend" formnovalidate>Request new code</button>
                </div>
            </form>
            <nav class="bl-entry-next" aria-label="Sign-in portals">
                <a href="login.php">Student sign in</a>
                <a href="teacher_login.php">Teacher sign in</a>
            </nav>
        <?php endif; ?>
    </section>
</main>
</body>
</html>
