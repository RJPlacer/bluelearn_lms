<?php
require_once dirname(__DIR__).'/app/Support/Frontend.php';
require_once __DIR__.'/branding_security.php';bl_auth_session();require __DIR__.'/connection.php';
$admin=bl_admin_guard($conn);$aid=(int)$admin['id'];$method=$_SERVER['REQUEST_METHOD']??'';
if($method==='POST'){
    bl_admin_post();$action=bl_auth_post('action');
    if(!in_array($action,['logo','add_slide','edit_slide','delete_slide'],true))bl_admin_abort(400,'Unknown branding action.');
    $id=0;$path=null;$started=false;$committing=false;
    try{
        if($action==='logo'){
            $path=bl_brand_upload(true);
            $conn->begin_transaction();$started=true;
            // Preserve the single existing logo row used by the existing front end.
            $logos=$conn->query('SELECT id FROM lms_logo ORDER BY id FOR UPDATE')->fetch_all(MYSQLI_ASSOC);
            if(count($logos)>1)throw new RuntimeException('Multiple logo rows; review before replacing');
            if(!$logos){$st=$conn->prepare('INSERT INTO lms_logo (logo_name,file_path) VALUES (?,?)');$name='BlueLearn';$st->bind_param('ss',$name,$path);}
            else{$id=(int)$logos[0]['id'];$st=$conn->prepare('UPDATE lms_logo SET file_path=? WHERE id=?');$st->bind_param('si',$path,$id);}
        }elseif($action==='add_slide'){
            $title=bl_brand_text('title',255,true);$description=bl_brand_text('description',4000);
            $path=bl_brand_upload(true);$conn->begin_transaction();$started=true;
            $st=$conn->prepare('INSERT INTO slideshow (image_path,title,description) VALUES (?,?,?)');$st->bind_param('sss',$path,$title,$description);
        }else{
            $id=bl_admin_id($_POST['slide_id']??null);
            if($action==='edit_slide'){$title=bl_brand_text('title',255,true);$description=bl_brand_text('description',4000);$path=bl_brand_upload(false);}
            $conn->begin_transaction();$started=true;
            $check=$conn->prepare('SELECT id FROM slideshow WHERE id=? FOR UPDATE');$check->bind_param('i',$id);$check->execute();$exists=$check->get_result()->fetch_assoc();$check->close();
            if(!$exists)throw new RuntimeException('Slide no longer exists');
            if($action==='delete_slide'){$st=$conn->prepare('DELETE FROM slideshow WHERE id=?');$st->bind_param('i',$id);}
            elseif($path===null){$st=$conn->prepare('UPDATE slideshow SET title=?,description=? WHERE id=?');$st->bind_param('ssi',$title,$description,$id);}
            else{$st=$conn->prepare('UPDATE slideshow SET image_path=?,title=?,description=? WHERE id=?');$st->bind_param('sssi',$path,$title,$description,$id);}
        }
        if(!$st->execute())throw new RuntimeException('Branding write failed');
        if($action==='add_slide'||($action==='logo'&&$id===0))$id=(int)$conn->insert_id;
        $st->close();$committing=true;if(!$conn->commit())throw new RuntimeException('Commit failed');$started=false;
        bl_admin_log($aid,'branding_'.$action,$id);bl_brand_notice('Branding changes saved.');
    }catch(Throwable $e){
        if($started){try{$conn->rollback();}catch(Throwable $ignored){}}
        // Remove only our new file on pre-commit failure. If commit outcome is unknown,
        // retain it rather than risk breaking a committed image reference.
        if($path!==null&&!$committing){try{$key=bl_brand_key($path);if($key!==null){$f=bl_brand_dir().DIRECTORY_SEPARATOR.$key;if(is_file($f)&&!is_link($f))@unlink($f);}}catch(Throwable $ignored){}}
        error_log('BlueLearn branding operation failed: '.$action);
        bl_admin_abort(503,'Branding operation unavailable. Check image requirements, storage permissions and existing records.');
    }
}
if($method!=='GET')bl_admin_abort(405,'Method not allowed.');
$logo=$conn->query('SELECT id,file_path FROM lms_logo ORDER BY id LIMIT 1')->fetch_assoc();
$page=filter_var($_GET['page']??1,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>1000000]])?:1;$offset=($page-1)*20;
$st=$conn->prepare('SELECT id,image_path,title,description FROM slideshow ORDER BY id LIMIT 21 OFFSET ?');$st->bind_param('i',$offset);$st->execute();$slides=$st->get_result()->fetch_all(MYSQLI_ASSOC);$st->close();$more=count($slides)>20;if($more)array_pop($slides);
$notice=$_SESSION['bl_brand_notice']??'';unset($_SESSION['bl_brand_notice']);
bl_admin_header('Logo and slideshow', $admin['username']); ?>
<div class="bl-admin-section-head bl-admin-branding-intro">
    <p class="bl-muted">Manage the images shown on the public BlueLearn site.</p>
    <a class="bl-button bl-button-secondary" href="index.php"><?= bl_visual_icon('globe') ?> View public site</a>
</div>
<?php if($notice): ?><p class="bl-notice" role="status"><?= bl_admin_e($notice) ?></p><?php endif; ?>
<p class="bl-muted" id="branding-image-rules">Use public PNG, JPEG or GIF images up to 4 MB, 4096 pixels per side, and 8 megapixels. BlueLearn saves uploads as static PNGs.</p>
<div class="bl-admin-settings-grid bl-admin-branding-grid">
    <section class="bl-card bl-admin-section" aria-labelledby="school-logo-heading">
        <h2 id="school-logo-heading"><?= bl_visual_icon('image') ?> School logo</h2>
        <?php $preview=bl_ui_brand_url('logo'); ?>
        <?php if($preview!==''): ?><div class="bl-admin-brand-preview bl-admin-logo-preview"><img src="<?= bl_admin_e($preview) ?>" alt="Current school logo"></div><?php endif; ?>
        <form method="post" enctype="multipart/form-data">
            <?= bl_admin_token() ?>
            <div class="bl-field"><label for="branding-logo">Replace logo</label><input id="branding-logo" type="file" name="image" accept="image/png,image/jpeg,image/gif" aria-describedby="branding-image-rules" required></div>
            <button class="bl-button" name="action" value="logo"><?= bl_visual_icon('upload') ?> Save logo</button>
        </form>
    </section>
    <section class="bl-card bl-admin-section" aria-labelledby="add-slide-heading">
        <h2 id="add-slide-heading"><?= bl_visual_icon('images') ?> Add slideshow image</h2>
        <form method="post" enctype="multipart/form-data">
            <?= bl_admin_token() ?>
            <div class="bl-field"><label for="new-slide-title">Title</label><input id="new-slide-title" name="title" maxlength="255" required></div>
            <div class="bl-field"><label for="new-slide-description">Description</label><textarea id="new-slide-description" name="description" maxlength="4000" rows="3"></textarea></div>
            <div class="bl-field"><label for="new-slide-image">Image</label><input id="new-slide-image" type="file" name="image" accept="image/png,image/jpeg,image/gif" aria-describedby="branding-image-rules" required></div>
            <button class="bl-button" name="action" value="add_slide"><?= bl_visual_icon('plus') ?> Add slide</button>
        </form>
    </section>
</div>
<section class="bl-admin-section" id="slideshow" aria-labelledby="slideshow-heading">
    <div class="bl-admin-section-head"><h2 id="slideshow-heading">Existing slideshow images</h2><span class="bl-muted"><?= count($slides) ?> on this page</span></div>
    <?php if(!$slides): ?><p class="bl-card">No slides on this page.</p><?php endif; ?>
    <div class="bl-admin-slides">
    <?php foreach($slides as $slide): $id=(int)$slide['id']; $preview=bl_ui_brand_url('slide',$id); ?>
        <article class="bl-card bl-admin-slide">
            <div>
                <h3><?= bl_admin_e($slide['title'] ?: 'Untitled slide') ?></h3>
                <?php if($preview!==''): ?><div class="bl-admin-brand-preview"><img src="<?= bl_admin_e($preview) ?>" alt="" loading="lazy"></div><?php else: ?><p class="bl-muted">Image preview unavailable.</p><?php endif; ?>
            </div>
            <div>
                <form method="post" enctype="multipart/form-data">
                    <?= bl_admin_token() ?><input type="hidden" name="slide_id" value="<?= $id ?>">
                    <div class="bl-field"><label for="slide-title-<?= $id ?>">Title</label><input id="slide-title-<?= $id ?>" name="title" maxlength="255" value="<?= bl_admin_e($slide['title']) ?>" required></div>
                    <div class="bl-field"><label for="slide-description-<?= $id ?>">Description</label><textarea id="slide-description-<?= $id ?>" name="description" maxlength="4000" rows="3"><?= bl_admin_e($slide['description']) ?></textarea></div>
                    <div class="bl-field"><label for="slide-image-<?= $id ?>">Replace image (optional)</label><input id="slide-image-<?= $id ?>" type="file" name="image" accept="image/png,image/jpeg,image/gif" aria-describedby="branding-image-rules"></div>
                    <button class="bl-button" name="action" value="edit_slide"><?= bl_visual_icon('pencil') ?> Save changes</button>
                </form>
                <form class="bl-admin-spaced" method="post" onsubmit="return confirm('Remove this slide from the public site?')">
                    <?= bl_admin_token() ?><input type="hidden" name="slide_id" value="<?= $id ?>">
                    <button class="bl-button bl-button-secondary bl-admin-danger" name="action" value="delete_slide"><?= bl_visual_icon('trash-2') ?> Remove slide</button>
                </form>
            </div>
        </article>
    <?php endforeach; ?>
    </div>
    <?php if($page>1 || $more): ?><nav class="bl-admin-pagination" aria-label="Slideshow pages">
        <?php if($page>1): ?><a class="bl-button bl-button-secondary" href="?page=<?= $page-1 ?>#slideshow">Previous</a><?php endif; ?>
        <span>Page <?= $page ?></span>
        <?php if($more): ?><a class="bl-button bl-button-secondary" href="?page=<?= $page+1 ?>#slideshow">Next</a><?php endif; ?>
    </nav><?php endif; ?>
    <p class="bl-muted bl-admin-spaced">BlueLearn retains replaced and removed files on disk for recovery.</p>
</section><?php bl_admin_footer(); ?>
