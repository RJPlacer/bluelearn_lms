<?php
require_once __DIR__.'/admin_security.php';bl_auth_session();require __DIR__.'/connection.php';$teacher=bl_session_guard($conn,'teacher');$id=(int)$teacher['id'];
if(($_SERVER['REQUEST_METHOD']??'')==='POST'){
    bl_admin_post();$n=filter_var($_POST['records_per_page']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>50]]);$sort=bl_auth_post('sort_order');if($n===false||!in_array($sort,['ASC','DESC'],true))bl_admin_abort(400,'Invalid settings.');
    $conn->begin_transaction();try{$st=$conn->prepare('SELECT id FROM users WHERE id=? FOR UPDATE');$st->bind_param('i',$id);$st->execute();$st->get_result();$st->close();$st=$conn->prepare('SELECT id FROM pagination_settings WHERE teacher_id=? LIMIT 1');$st->bind_param('i',$id);$st->execute();$exists=$st->get_result()->fetch_assoc();$st->close();if($exists){$st=$conn->prepare('UPDATE pagination_settings SET records_per_page=?,sort_order=? WHERE teacher_id=?');$st->bind_param('isi',$n,$sort,$id);}else{$st=$conn->prepare('INSERT INTO pagination_settings (teacher_id,records_per_page,sort_order) VALUES (?,?,?)');$st->bind_param('iis',$id,$n,$sort);}$st->execute();$st->close();$conn->commit();bl_auth_redirect('edit_customer_page.php?saved=1');}catch(Throwable $e){$conn->rollback();bl_admin_abort(503,'Settings unavailable.');}
}
if(($_SERVER['REQUEST_METHOD']??'')!=='GET')bl_admin_abort(405,'Method not allowed.');
$st=$conn->prepare('SELECT records_per_page,sort_order FROM pagination_settings WHERE teacher_id=? LIMIT 1');$st->bind_param('i',$id);$st->execute();$row=$st->get_result()->fetch_assoc()??[];$st->close();
require dirname(__DIR__).'/app/Views/TeacherPage.php';
bl_teacher_page_start('edit_customer_page.php',$teacher['username'],'Course list preferences','Choose how courses are displayed in your personal teaching workspace.');
?>
<div class="bl-teacher-settings-layout">
    <section class="bl-card">
        <h2>Course display</h2>
        <p class="bl-muted">These settings apply to your account only.</p>
        <?php if(isset($_GET['saved'])): ?><p class="bl-notice" role="status">Settings saved.</p><?php endif; ?>
        <form method="post">
            <?= bl_admin_token() ?>
            <div class="bl-field"><label for="records_per_page">Courses per page</label><input type="number" id="records_per_page" name="records_per_page" min="1" max="50" value="<?= (int)($row['records_per_page']??3) ?>" required aria-describedby="page-help"><small class="bl-muted" id="page-help">Choose a value from 1 to 50.</small></div>
            <div class="bl-field"><label for="sort_order">Course order</label><select id="sort_order" name="sort_order"><option value="ASC" <?= ($row['sort_order']??'ASC')==='ASC'?'selected':'' ?>>Ascending</option><option value="DESC" <?= ($row['sort_order']??'')==='DESC'?'selected':'' ?>>Descending</option></select></div>
            <div class="bl-teacher-form-actions"><a class="bl-button bl-button-secondary" href="teacher_courses.php">View courses</a><button type="submit" class="bl-button">Save preferences</button></div>
        </form>
    </section>
    <aside class="bl-card"><h2>About these preferences</h2><p class="bl-muted">Course list settings adjust the number and ordering of courses shown in your workspace. School-wide appearance is managed by administrators.</p><a href="teacher_home.php">Return to dashboard</a></aside>
</div>
<?php bl_teacher_page_end(); ?>
