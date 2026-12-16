<?php
// Shared presentation for authenticated student and teacher accounts.
require_once __DIR__.'/PortalChrome.php';
$e = 'bl_backend_e';
$roleLabel = $profileRole === 'teacher' ? 'Teacher' : 'Student';
$passwordRoute = $profileRole === 'teacher' ? 'create_new_password.php' : 'create_new_stud_pass.php';
$name = implode(' ', array_filter([$me['fname'] ?? '', $me['mname'] ?? '', $me['lname'] ?? ''], static fn($v) => $v !== '' && $v !== null && $v !== 'N/A'));
$notice = $_SESSION['bl_profile_notice'] ?? null;
unset($_SESSION['bl_profile_notice']);
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Account settings | BlueLearn</title>
    <link rel="stylesheet" href="../css/bluelearn-ui.css">
    <link rel="stylesheet" href="../css/portal-overview.css">
    <link rel="stylesheet" href="../css/b8-responsive.css">
    <link rel="stylesheet" href="../css/visual-system.css">
    <link rel="stylesheet" href="../css/account-settings.css">
    <script src="../js/visual-system.js" defer></script>
    <script src="../js/profile-settings.js" defer></script>
    <script src="../js/birth-date-age.js" defer></script>
</head>
<body class="bl-ui bl-portal bl-account-settings">
<a class="bl-skip" href="#main">Skip to content</a>
<div class="bl-portal-layout">
    <?php bl_visual_sidebar($profileRole, $profileRoute); ?>
    <div class="bl-portal-main">
        <?php bl_visual_topbar($profileRole, $profileRoute, $me['username']); ?>
        <main id="main" class="bl-portal-content bl-settings-content" tabindex="-1">
            <header class="bl-settings-heading">
                <h1>Account settings</h1>
                <p class="bl-muted">Manage your personal information and profile photo.</p>
            </header>
            <?php if ($notice !== null): ?>
                <p class="bl-notice" role="status"><?= $e($notice) ?></p>
            <?php endif; ?>
            <div class="bl-settings-layout">
                <aside class="bl-settings-summary" aria-label="Profile overview">
                    <section class="bl-card bl-settings-photo">
                        <h2>Profile photo</h2>
                        <button type="button" class="bl-settings-avatar" id="photo_zoom" aria-label="View profile photo">
                            <img src="<?= $e(bl_ui_profile_url()) ?>" alt="Profile photo" id="profile_holder" width="120" height="120">
                        </button>
                        <h3><?= $e($name !== '' ? $name : $me['username']) ?></h3>
                        <p class="bl-muted">@<?= $e($me['username']) ?></p>
                        <span class="bl-settings-role"><?= $e($roleLabel) ?></span>
                        <form action="<?= $e($profileRoute) ?>" method="post" id="account_form" enctype="multipart/form-data">
                            <input type="hidden" name="csrf_token" value="<?= $e(bl_auth_csrf()) ?>">
                            <div class="bl-field">
                                <label for="custom-file-input">Choose a new photo</label>
                                <input type="file" id="custom-file-input" name="<?= $e($photoField) ?>" accept="image/jpeg,image/png,image/gif" aria-describedby="photo-help" required>
                                <small class="bl-muted" id="photo-help">JPG, PNG or GIF, up to 2 MB.</small>
                            </div>
                            <button class="bl-button bl-button-secondary" type="submit" name="upload" value="1" id="uploadfile">Upload photo</button>
                        </form>
                    </section>
                </aside>
                <div class="bl-settings-details">
                    <section class="bl-card" aria-labelledby="personal-heading">
                        <div class="bl-settings-section-head">
                            <div>
                                <h2 id="personal-heading">Personal information</h2>
                                <p class="bl-muted" id="edit-help">Select Edit profile to update your details.</p>
                            </div>
                            <button type="button" id="edit_profile_btn" class="bl-button bl-button-secondary" aria-controls="personal_info_table" aria-expanded="false">Edit profile</button>
                        </div>
                        <form action="update_personal_info.php" method="post" id="personal_info_form">
                            <input type="hidden" name="csrf_token" value="<?= $e(bl_auth_csrf()) ?>">
                            <fieldset id="personal_info_table" class="bl-settings-fields" aria-label="Personal information">
                                <?php foreach (['fname'=>'First name','mname'=>'Middle name','lname'=>'Last name','number'=>'Phone number'] as $key=>$label): ?>
                                    <div class="bl-field">
                                        <label for="<?= $e($key) ?>"><?= $e($label) ?></label>
                                        <input id="<?= $e($key) ?>" name="<?= $e($key) ?>" type="<?= $key==='number'?'tel':'text' ?>" maxlength="<?= $key==='number'?20:50 ?>" value="<?= $e($me[$key] ?? '') ?>" disabled>
                                    </div>
                                <?php endforeach; ?>
                                <div class="bl-field">
                                    <label for="birth_date">Date of birth</label>
                                    <input id="birth_date" name="birth_date" type="date" value="<?= $e($me['birth_date'] ?? '') ?>" min="1900-01-01" max="<?= date('Y-m-d') ?>" disabled>
                                </div>
                                <div class="bl-field">
                                    <label for="age">Age</label>
                                    <input id="age" type="text" value="<?= $e($me['age'] ?? '') ?>" placeholder="—" readonly data-bl-age>
                                </div>
                                <div class="bl-field">
                                    <label for="gender">Gender</label>
                                    <select name="gender" id="gender" disabled>
                                        <option value="N/A" <?= !in_array($me['gender'] ?? '', ['Male','Female'], true) ? 'selected' : '' ?>>Not specified</option>
                                        <option value="Male" <?= ($me['gender'] ?? '') === 'Male' ? 'selected' : '' ?>>Male</option>
                                        <option value="Female" <?= ($me['gender'] ?? '') === 'Female' ? 'selected' : '' ?>>Female</option>
                                    </select>
                                </div>
                            </fieldset>
                            <div class="bl-settings-form-footer">
                                <span class="bl-muted" role="status" id="profile_edit_status">Viewing profile</span>
                                <button class="bl-button" type="submit" name="saveStudentInfo" value="1" id="saveBtn" disabled>Save changes</button>
                            </div>
                        </form>
                    </section>
                    <section class="bl-card" aria-labelledby="account-heading">
                        <div class="bl-settings-section-head">
                            <div><h2 id="account-heading">Account &amp; security</h2><p class="bl-muted">Your sign-in details and account information.</p></div>
                        </div>
                        <dl class="bl-settings-account">
                            <div><dt>Username</dt><dd><?= $e($me['username']) ?></dd></div>
                            <div><dt>Email address</dt><dd><?= $e($me['email']) ?></dd></div>
                            <div><dt>Account role</dt><dd><?= $e($roleLabel) ?></dd></div>
                            <div><dt>Created at</dt><dd><?= $e($me['created_at'] ?? 'Not available') ?></dd></div>
                        </dl>
                        <div class="bl-settings-security">
                            <div><h3>Password</h3><p class="bl-muted">Your password is never displayed.</p></div>
                            <a class="bl-button bl-button-secondary" href="<?= $e($passwordRoute) ?>">Change password</a>
                        </div>
                    </section>
                </div>
            </div>
        </main>
    </div>
</div>
<dialog class="bl-settings-dialog" id="photo_dialog" aria-label="Profile photo preview">
    <form method="dialog"><button class="bl-button bl-button-secondary" type="submit">Close</button></form>
    <img src="<?= $e(bl_ui_profile_url()) ?>" alt="Profile photo preview" id="profile_zoomed">
</dialog>
</body>
</html>
