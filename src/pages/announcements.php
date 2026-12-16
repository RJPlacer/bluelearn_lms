<?php
require_once __DIR__ . '/announcement_security.php';
bl_auth_session();
require __DIR__ . '/connection.php';
$me=bl_session_guard($conn);
$method=$_SERVER['REQUEST_METHOD']??'';
if ($method==='GET' && isset($_GET['announcement_id'])) {
    $id=bl_course_id($_GET['announcement_id']);
    $announcement=$conn->execute_query('SELECT title,content,created_at FROM announcements WHERE id=?',[$id])->fetch_assoc();
    if (!$announcement) bl_course_abort(404,'Announcement unavailable.');
    $teacher=$me['role']==='teacher';
    $route='announcements.php';
    require dirname(__DIR__).'/app/Views/AnnouncementDetail.php';
    return;
}
if($me['role']!=='teacher'){
    if($method==='GET')bl_auth_redirect('home.php');
    bl_course_abort(403,'Only teachers can manage announcements.');
}
$teacher=(int)$me['id'];
$requestedPage = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 1;
if($method==='POST')bl_announce_mutate($conn,$teacher,$requestedPage);
if($method!=='GET'){header('Allow: GET, POST');bl_course_abort(405,'Method not allowed.');}
header('Cache-Control: private, no-store');
try{
    $pageSize = 10;
    $totalAnnouncements = (int) $conn->query('SELECT COUNT(*) FROM announcements')->fetch_row()[0];
    $totalPages = max(1, (int) ceil($totalAnnouncements / $pageSize));
    $page = min($requestedPage, $totalPages);
    $offset = ($page - 1) * $pageSize;
    $rows = $conn->execute_query(
        'SELECT a.id, a.title, a.content, a.created_at, a.author_teacher_id, u.username AS author_name
         FROM announcements a LEFT JOIN users u ON u.id = a.author_teacher_id
         ORDER BY a.created_at DESC, a.id DESC LIMIT ? OFFSET ?',
        [$pageSize, $offset]
    )->fetch_all(MYSQLI_ASSOC);
}catch(Throwable $e){error_log('BlueLearn: announcement read failed');bl_course_abort(503,'Announcements unavailable. Verify database migration 003 and contact support.');}
$liveRequest=($_GET['bl_live']??null)==='1';
$notice=$liveRequest?'':($_SESSION['bl_announce_notice']??'');
if(!$liveRequest)unset($_SESSION['bl_announce_notice']);
$pageUrl = static fn(int $number): string => 'announcements.php?page='.$number.'#existing-title';
$editUrl = $page > 1 ? 'announcements.php?page='.$page : 'announcements.php';
require dirname(__DIR__).'/app/Views/TeacherPage.php';
bl_teacher_page_start('announcements.php',$me['username'],'Announcements','Share school-wide updates with the BlueLearn community.');
?>
<?php if($notice!==''): ?><p class="bl-notice" role="status"><?= bl_announce_escape($notice) ?></p><?php endif; ?>
<details class="bl-management-create"<?= $totalAnnouncements === 0 ? ' open' : '' ?>>
    <summary class="bl-button"><?= bl_visual_icon('plus') ?> New announcement</summary>
    <form method="post" action="announcements.php">
        <?php bl_teacher_csrf(); ?>
        <input type="hidden" name="announcement_action" value="create">
        <input type="hidden" name="request_key" value="<?= bin2hex(random_bytes(16)) ?>">
        <div class="bl-field"><label for="new-title">Title</label><input id="new-title" name="title" maxlength="255" required></div>
        <div class="bl-field"><label for="new-content">Message</label><textarea id="new-content" name="content" rows="5" maxlength="12000" required></textarea></div>
        <button type="submit" class="bl-button" id="addAnnouncementBtn">Publish announcement</button>
    </form>
</details>
<section class="bl-teacher-feed" aria-labelledby="existing-title" id="bl-announcement-feed" data-bl-live>
    <div class="bl-teacher-section-head">
        <h2 id="existing-title">Recent announcements</h2>
        <span class="bl-teacher-pill"><?= $totalAnnouncements ?> total</span>
    </div>
    <?php if(!$rows): ?><p class="bl-card">No announcements yet.</p><?php endif; ?>
    <?php foreach($rows as $row): $id=(int)$row['id']; $mine=bl_announce_can_edit($row['author_teacher_id'],$teacher); ?>
    <article class="bl-card bl-teacher-announcement bl-management-record">
        <div class="bl-teacher-section-head">
            <div><h3><?= bl_announce_escape($row['title']) ?></h3><p class="bl-muted"><?= bl_announce_escape($row['author_name']??'Legacy / unassigned') ?> &middot; <?= bl_announce_escape($row['created_at']) ?></p></div>
            <?php if(!$mine): ?><span class="bl-teacher-pill">Read only</span><?php endif; ?>
        </div>
        <p class="bl-teacher-announcement-text"><?= bl_announce_escape($row['content']) ?></p>
        <?php if($mine): ?>
        <details class="bl-management-options">
            <summary class="bl-button bl-button-secondary" aria-label="Actions for <?= bl_announce_escape($row['title']) ?>">Actions <?= bl_visual_icon('chevron-down') ?></summary>
            <div class="bl-management-panel">
                <form method="post" action="<?= bl_announce_escape($editUrl) ?>">
                    <?php bl_teacher_csrf(); ?>
                    <input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="announcement_action" value="update">
                    <div class="bl-field"><label for="title-<?= $id ?>">Title</label><input id="title-<?= $id ?>" name="title" required maxlength="255" value="<?= bl_announce_escape($row['title']) ?>"></div>
                    <div class="bl-field"><label for="content-<?= $id ?>">Message</label><textarea id="content-<?= $id ?>" name="content" rows="5" maxlength="12000" required><?= bl_announce_escape($row['content']) ?></textarea></div>
                    <button type="submit" class="bl-button">Save changes</button>
                </form>
                <form method="post" action="<?= bl_announce_escape($editUrl) ?>" onsubmit="return confirm('Delete this announcement?');" class="bl-teacher-delete-form">
                    <?php bl_teacher_csrf(); ?>
                    <input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="announcement_action" value="delete">
                    <button type="submit" class="bl-button bl-button-secondary bl-teacher-danger"><?= bl_visual_icon('trash-2') ?> Delete announcement</button>
                </form>
            </div>
        </details>
        <?php endif; ?>
    </article>
    <?php endforeach; ?>
    <?php bl_teacher_pagination($page, $totalPages, $pageUrl, 'Announcement pages'); ?>
</section>
<?php bl_teacher_page_end(); ?>
