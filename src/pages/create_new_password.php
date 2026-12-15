<?php
require_once __DIR__.'/auth_security.php';
bl_auth_session();
if (!bl_auth_id('teacher')) { http_response_code(403); exit('Forbidden'); }
require __DIR__.'/connection.php';
$me=bl_session_guard($conn,'teacher');
$notice=$_SESSION['bl_change_notice']??'';
unset($_SESSION['bl_change_notice']);
require dirname(__DIR__).'/app/Views/TeacherPage.php';
bl_teacher_page_start('create_new_password.php',$me['username'],'Change password','Manage your account security and update your sign-in password.');
?>
<div class="bl-teacher-settings-layout">
    <section class="bl-card">
        <h2>Update password</h2>
        <?php if($notice!==''): ?><p class="bl-notice" role="status"><?= bl_visual_escape($notice) ?></p><?php endif; ?>
        <form action="change_password.php" method="post" id="teacher-password-form">
            <?php bl_teacher_csrf(); ?>
            <div class="bl-field"><label for="current_password">Current password</label><input id="current_password" name="current_password" type="password" autocomplete="current-password" maxlength="72" required></div>
            <div class="bl-field"><label for="new_password">New password</label><input id="new_password" name="new_password" type="password" autocomplete="new-password" minlength="8" maxlength="72" pattern="(?=.*[A-Za-z])(?=.*[0-9]).{8,72}" required aria-describedby="password-rules"></div>
            <div class="bl-field"><label for="confirm_new_password">Confirm new password</label><input id="confirm_new_password" name="confirm_new_password" type="password" autocomplete="new-password" maxlength="72" required></div>
            <label class="bl-teacher-check"><input type="checkbox" data-bl-password-visibility> Show passwords</label>
            <div class="bl-teacher-form-actions"><a class="bl-button bl-button-secondary" href="teacher_account_settings.php">Back to account</a><button class="bl-button" type="submit" name="teacherNewPass" id="createBtn">Change password</button></div>
        </form>
    </section>
    <aside class="bl-card" id="password-rules"><h2>Password requirements</h2><ul class="bl-teacher-list"><li>At least 8 characters</li><li>At least one letter</li><li>At least one number</li></ul><p class="bl-muted">Choose a unique password that you don't use elsewhere.</p></aside>
</div>
<?php bl_teacher_page_end(); ?>
