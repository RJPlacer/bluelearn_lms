<?php
require_once __DIR__ . '/announcement_security.php';
bl_auth_session();
require __DIR__ . '/connection.php';
$me=bl_session_guard($conn);
$method=$_SERVER['REQUEST_METHOD']??'';
if($me['role']!=='teacher'){
    if($method==='GET')bl_auth_redirect('home.php');
    bl_course_abort(403,'Only teachers can manage announcements.');
}
$teacher=(int)$me['id'];
if($method==='POST')bl_announce_mutate($conn,$teacher);
if($method!=='GET'){header('Allow: GET, POST');bl_course_abort(405,'Method not allowed.');}
try{
    $announcements=$conn->query('SELECT a.id,a.title,a.content,a.created_at,a.author_teacher_id,u.username AS author_name FROM announcements a LEFT JOIN users u ON u.id=a.author_teacher_id ORDER BY a.created_at DESC,a.id DESC');
}catch(Throwable $e){error_log('BlueLearn: announcement read failed');bl_course_abort(503,'Announcements unavailable. Verify database migration 003 and contact support.');}
$notice=$_SESSION['bl_announce_notice']??'';unset($_SESSION['bl_announce_notice']);
$rows=$announcements->fetch_all(MYSQLI_ASSOC);
require dirname(__DIR__).'/app/Views/TeacherPage.php';
bl_teacher_page_start('announcements.php',$me['username'],'Announcements','Share school-wide updates with the BlueLearn community.');
?>
<?php if($notice!==''): ?><p class="bl-notice" role="status"><?= bl_announce_escape($notice) ?></p><?php endif; ?>
<div class="bl-teacher-announce-layout">
    <section class="bl-card" aria-labelledby="create-title">
        <h2 id="create-title">Create announcement</h2>
        <p class="bl-muted">Announcements are visible across BlueLearn.</p>
        <form method="post" action="announcements.php">
            <?php bl_teacher_csrf(); ?>
            <input type="hidden" name="announcement_action" value="create">
            <div class="bl-field"><label for="new-title">Title</label><input id="new-title" name="title" maxlength="255" required placeholder="Announcement title"></div>
            <div class="bl-field"><label for="new-content">Message</label><textarea id="new-content" name="content" rows="6" maxlength="12000" required placeholder="Write your announcement"></textarea></div>
            <button type="submit" class="bl-button" id="addAnnouncementBtn">Create announcement</button>
        </form>
    </section>
    <section aria-labelledby="existing-title" class="bl-teacher-feed">
        <div class="bl-teacher-section-head"><div><h2 id="existing-title">Recent announcements</h2><p class="bl-muted">You can edit or delete announcements you created.</p></div><span class="bl-teacher-pill"><?= count($rows) ?> total</span></div>
        <?php if(!$rows): ?><div class="bl-card bl-teacher-empty"><h3>No announcements yet</h3><p>Use the form to publish your first update.</p></div><?php endif; ?>
        <?php foreach($rows as $row): $id=(int)$row['id'];$mine=bl_announce_can_edit($row['author_teacher_id'],$teacher); ?>
        <article class="bl-card bl-teacher-announcement">
            <div class="bl-teacher-section-head">
                <div><h3><?= bl_announce_escape($row['title']) ?></h3><p class="bl-muted"><?= bl_announce_escape($row['author_name']??'Legacy / unassigned') ?> · <?= bl_announce_escape($row['created_at']) ?></p></div>
                <span class="bl-teacher-pill"><?= $mine?'Your announcement':'Read only' ?></span>
            </div>
            <p class="bl-teacher-announcement-text"><?= bl_announce_escape($row['content']) ?></p>
            <?php if($mine): ?>
                <details class="bl-teacher-edit">
                    <summary>Edit announcement</summary>
                    <form method="post" action="announcements.php">
                        <?php bl_teacher_csrf(); ?>
                        <input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="announcement_action" value="update">
                        <div class="bl-field"><label for="title-<?= $id ?>">Title</label><input id="title-<?= $id ?>" name="title" required maxlength="255" value="<?= bl_announce_escape($row['title']) ?>"></div>
                        <div class="bl-field"><label for="content-<?= $id ?>">Message</label><textarea id="content-<?= $id ?>" name="content" rows="5" maxlength="12000" required><?= bl_announce_escape($row['content']) ?></textarea></div>
                        <button type="submit" class="bl-button">Save changes</button>
                    </form>
                    <form method="post" action="announcements.php" onsubmit="return confirm('Delete this announcement?');" class="bl-teacher-delete-form">
                        <?php bl_teacher_csrf(); ?>
                        <input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="announcement_action" value="delete">
                        <button type="submit" class="bl-button bl-button-secondary bl-teacher-danger">Delete announcement</button>
                    </form>
                </details>
            <?php endif; ?>
        </article>
        <?php endforeach; ?>
    </section>
</div>
<?php bl_teacher_page_end(); ?>
