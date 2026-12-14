<?php
// A1.4c. Branding is public; academic storage remains private and unchanged.
require_once __DIR__.'/admin_security.php';
require_once __DIR__.'/backend_review.php';
function bl_brand_normal(string $p): string {
    $p=str_replace('\\','/',$p); return PHP_OS_FAMILY==='Windows'?strtolower($p):$p;
}
function bl_brand_dir(): string {
    $root=realpath(dirname(__DIR__,2));
    if($root===false)throw new RuntimeException('Project directory unavailable');
    foreach ([$root.DIRECTORY_SEPARATOR.'uploads',$root.DIRECTORY_SEPARATOR.'uploads'.DIRECTORY_SEPARATOR.'branding'] as $dir) {
        $real=realpath($dir);
        if($real===false || !is_dir($dir) || is_link($dir) || bl_brand_normal($real)!==bl_brand_normal($dir))throw new RuntimeException('Unsafe or missing branding directory');
    }
    $guard=$dir.DIRECTORY_SEPARATOR.'.htaccess';
    if(is_link($guard)||!is_file($guard)||hash('sha256',str_replace("\r\n","\n",(string)file_get_contents($guard)))!=='826daf2a8226057a89f433cf20f671d83781e99ddba0ef7522f2f7874c66894f')throw new RuntimeException('Branding Apache guard missing or changed');
    return $dir;
}
function bl_brand_key($value): ?string {
    if(!is_string($value)||!preg_match('~^\.\./\.\./uploads/branding/([a-f0-9]{48}\.png)$~D',$value,$m))return null;
    return $m[1];
}
function bl_brand_text(string $key,int $max,bool $required=false): string {
    $v=$_POST[$key]??'';
    if(!is_string($v)||strlen($v)>$max||preg_match('//u',$v)!==1||preg_match('/[\x00-\x08\x0b\x0c\x0e-\x1f\x7f]/',$v)||($required&&trim($v)===''))bl_admin_abort(422,'Invalid title or description.');
    return trim($v);
}
function bl_brand_upload(bool $required): ?string {
    $f=$_FILES['image']??null;
    if($f===null||(is_array($f)&&($f['error']??null)===UPLOAD_ERR_NO_FILE)) {
        if($required)bl_admin_abort(422,'Choose an image.'); return null;
    }
    if(!is_array($f)||($f['error']??null)!==UPLOAD_ERR_OK||!is_string($f['tmp_name']??null)||!is_uploaded_file($f['tmp_name']))bl_admin_abort(422,'Invalid upload or PHP upload limit exceeded.');
    if(!extension_loaded('gd')||!extension_loaded('fileinfo'))bl_admin_abort(503,'Branding uploads require PHP GD and Fileinfo.');
    $tmp=$f['tmp_name'];$size=filesize($tmp);
    if($size===false||$size<1||$size>4*1024*1024)bl_admin_abort(422,'Images must be at most 4 MB.');
    $mime=(new finfo(FILEINFO_MIME_TYPE))->file($tmp);$info=@getimagesize($tmp);
    if(!in_array($mime,['image/png','image/jpeg','image/gif'],true)||!is_array($info)||($info['mime']??null)!==$mime||$info[0]<1||$info[1]<1||$info[0]>4096||$info[1]>4096||$info[0]*$info[1]>8000000)bl_admin_abort(422,'Use a valid PNG, JPEG or GIF within 4096 pixels and 8 megapixels.');
    $dir=bl_brand_dir();if(!is_writable($dir))throw new RuntimeException('Branding directory not writable');
    $data=file_get_contents($tmp);$image=$data===false?false:@imagecreatefromstring($data);unset($data);
    if($image===false)bl_admin_abort(422,'Image decoding failed.');
    // Re-encode pixel data only; never publish the client-supplied bytes or filename.
    $canvas=null;$stage=null;$out=null;$published=false;
    try{
        $canvas=imagecreatetruecolor(imagesx($image),imagesy($image));
        if($canvas===false)throw new RuntimeException('Image allocation failed');
        imagealphablending($canvas,false);imagesavealpha($canvas,true);
        $transparent=imagecolorallocatealpha($canvas,0,0,0,127);imagefill($canvas,0,0,$transparent);
        if(!imagecopy($canvas,$image,0,0,0,0,imagesx($image),imagesy($image)))throw new RuntimeException('Image conversion failed');
        $name=bin2hex(random_bytes(24)).'.png';$out=$dir.DIRECTORY_SEPARATOR.$name;$stage=$dir.DIRECTORY_SEPARATOR.$name.'.tmp';
        $handle=@fopen($stage,'xb');if($handle===false){$stage=null;throw new RuntimeException('Image reservation failed');}
        try{if(!imagepng($canvas,$handle,6))throw new RuntimeException('Image encoding failed');}finally{fclose($handle);}
        $encoded=filesize($stage);
        if($encoded===false||$encoded<8||$encoded>32*1024*1024)throw new RuntimeException('Encoded image size invalid');
        // Publish without overwrite. Random names and exclusive reservation.
        $handle=@fopen($out,'xb');if($handle===false){$out=null;throw new RuntimeException('Image reservation failed');}fclose($handle);
        if(!@rename($stage,$out)){
            // Windows rename can fail on a pre-existing target: copy into our exclusive reservation.
            if(!@copy($stage,$out)||filesize($out)!==$encoded)throw new RuntimeException('Image publish failed');
        }
        $published=true;return '../../uploads/branding/'.$name;
    }finally{
        if($stage!==null && is_file($stage))@unlink($stage);
        if(!$published && $out!==null && is_file($out))@unlink($out);
        if($canvas!==null&&$canvas!==false)imagedestroy($canvas);imagedestroy($image);
    }
}
function bl_brand_notice(string $message): void {$_SESSION['bl_brand_notice']=$message;bl_auth_redirect('admin_branding.php');}
function bl_brand_preview($path): string {return bl_review_image($path);}
