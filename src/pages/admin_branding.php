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
bl_admin_header('Logo and slideshow'); ?>
<p><a href="admin_dashboard.php">Return to administration</a> &middot; <a href="index.php">View public site</a></p>
<?php if($notice): ?><p class="notice" role="status"><?= bl_admin_e($notice) ?></p><?php endif; ?>
<p class="muted">Public branding images only. PNG, JPEG or GIF, max 4 MB, max 4096 pixels per side and 8 megapixels. All new images are converted to static PNG. Do not upload private academic records or personal information here.</p>
<section><h2>School logo</h2><?php $preview=bl_ui_brand_url('logo');if($preview!==''): ?><img src="<?= $preview ?>" alt="Current school logo" style="max-width:200px;max-height:140px;object-fit:contain"><?php endif; ?>
<form method="post" enctype="multipart/form-data"><?= bl_admin_token() ?><label>Replace logo <input type="file" name="image" accept="image/png,image/jpeg,image/gif" required></label><button name="action" value="logo">Save logo</button></form></section>
<section><h2>Add slideshow image</h2><form method="post" enctype="multipart/form-data"><?= bl_admin_token() ?><label>Title <input name="title" maxlength="255" required></label><label>Description <textarea name="description" maxlength="4000" rows="3"></textarea></label><label>Image <input type="file" name="image" accept="image/png,image/jpeg,image/gif" required></label><button name="action" value="add_slide">Add slide</button></form></section>
<section><h2>Existing slideshow images</h2><?php if(!$slides): ?><p>No slides on this page.</p><?php endif; ?>
<?php foreach($slides as $slide): $preview=bl_ui_brand_url('slide',(int)$slide['id']); ?>
<article style="border-bottom:1px solid #d7e1ee;padding:1rem 0"><h3>Slide <?= (int)$slide['id'] ?></h3>
<?php if($preview!==''): ?><img src="<?= $preview ?>" alt="<?= bl_admin_e($slide['title']) ?>" style="max-width:100%;max-height:180px;object-fit:contain"><?php else: ?><p>Image preview unavailable.</p><?php endif; ?>
<form method="post" enctype="multipart/form-data"><?= bl_admin_token() ?><input type="hidden" name="slide_id" value="<?= (int)$slide['id'] ?>"><label>Title <input name="title" maxlength="255" value="<?= bl_admin_e($slide['title']) ?>" required></label><label>Description <textarea name="description" maxlength="4000" rows="3"><?= bl_admin_e($slide['description']) ?></textarea></label><label>Replace image (optional) <input type="file" name="image" accept="image/png,image/jpeg,image/gif"></label><button name="action" value="edit_slide">Save changes</button></form>
<form method="post" onsubmit="return confirm('Remove this slide from the public site?')"><?= bl_admin_token() ?><input type="hidden" name="slide_id" value="<?= (int)$slide['id'] ?>"><button class="danger" name="action" value="delete_slide">Remove slide</button></form></article>
<?php endforeach; ?><p><?php if($page>1): ?><a href="?page=<?= $page-1 ?>">Previous</a><?php endif; ?> Page <?= $page ?> <?php if($more): ?><a href="?page=<?= $page+1 ?>">Next</a><?php endif; ?></p>
<p class="muted">Removed or replaced images are retained on disk for recovery; the corresponding slide is no longer listed. Physical cleanup is a separate maintenance task.</p></section><?php bl_admin_footer(); ?>
