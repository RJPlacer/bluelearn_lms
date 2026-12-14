<?php
// A4.1–A4.4: page-relative URLs and constrained local raster image resolution.
function bl_ui_root(): string { return dirname(__DIR__, 3); }
function bl_ui_same(string $a,string $b): bool {
    $a=str_replace('\\','/',$a);$b=str_replace('\\','/',$b);
    return PHP_OS_FAMILY==='Windows'?strcasecmp($a,$b)===0:$a===$b;
}
function bl_ui_file(string $root,string $rel): ?string {
    $root=realpath($root);if($root===false)return null;
    $candidate=$root.DIRECTORY_SEPARATOR.str_replace('/',DIRECTORY_SEPARATOR,$rel);
    $actual=realpath($candidate);
    if($actual===false||!bl_ui_same($actual,$candidate)||!is_file($actual)||!is_readable($actual)||is_link($candidate))return null;
    return $actual;
}
function bl_ui_image_candidates($raw,string $kind): array {
    if(!is_string($raw)||strlen($raw)>255||!in_array($kind,['logo','slide','profile'],true))return [];
    // Only explicit historical prefixes; no arbitrary path normalization, URLs or traversal.
    if(preg_match('~[\x00-\x1f\x7f\\\\%:?#]~',$raw)||str_contains($raw,'//'))return [];
    $raw=preg_replace('~^/(?:bluelearnlms|bluelearn)/~i','',$raw);
    $raw=preg_replace('~^(?:\.\./){1,2}(?=(?:src/)?images/|uploads/|pics/|upload/)~','',$raw);
    if(str_contains($raw,'..'))return [];
    if(!preg_match('~^(?:(.*)/)?([a-zA-Z0-9_(). -]+\.(?:png|jpe?g|gif|webp))$~iD',$raw,$m))return [];
    $prefix=$m[1]??'';$name=$m[2];
    if($name[0]==='.'||str_ends_with($name,' '))return [];
    if(in_array($prefix,['src/images','images','pics','src/pages/pics',''],true))return ['src/images/'.$name];
    if($kind!=='profile'&&$prefix==='uploads/branding'&&preg_match('/^[a-f0-9]{48}\.png$/D',$name))return ['uploads/branding/'.$name];
    if($kind==='logo'&&in_array($prefix,['uploads/logos','logos'],true))return ['uploads/logos/'.$name];
    // Legacy slideshow/profile rows used upload/ or uploads/. Never include academic directories.
    if(in_array($kind,['slide','profile'],true)&&in_array($prefix,['upload','uploads','src/pages/upload','src/uploads'],true)){
        if($prefix==='uploads')return ['uploads/'.$name];
        if($prefix==='src/pages/upload')return ['src/pages/upload/'.$name];
        if($prefix==='src/uploads')return ['src/uploads/'.$name];
        return ['src/pages/upload/'.$name,'uploads/'.$name,'upload/'.$name];
    }
    return [];
}
function bl_ui_resolve($raw,string $kind,?string $root=null): ?string {
    $matches=[];foreach(bl_ui_image_candidates($raw,$kind) as $rel){$f=bl_ui_file($root??bl_ui_root(),$rel);if($f!==null)$matches[$f]=$f;}
    return count($matches)===1?reset($matches):null;
}
function bl_ui_brand_url(string $kind,int $id=0): string {
    if($kind==='logo')return 'branding_image.php?kind=logo';
    return $kind==='slide'&&$id>0?'branding_image.php?kind=slide&amp;id='.$id:'../images/welcome_image.png';
}
function bl_ui_profile_url(): string { return 'profile_image.php'; }
function bl_ui_fallback(string $kind): void {
    $path=['logo'=>'../images/bluelearn_logo_001.png','slide'=>'../images/welcome_image.png','profile'=>'../images/profile.webp'][$kind];
    header('Cache-Control: no-store');header('Location: '.$path,true,302);exit;
}
function bl_ui_send_image($raw,string $kind): void {
    $file=bl_ui_resolve($raw,$kind);
    if($file===null||!extension_loaded('gd')||!extension_loaded('fileinfo'))bl_ui_fallback($kind);
    $size=@filesize($file);if($size===false||$size<1||$size>8*1024*1024)bl_ui_fallback($kind);
    $info=@getimagesize($file);$mime=(new finfo(FILEINFO_MIME_TYPE))->file($file);
    if(!$info||!in_array($mime,['image/png','image/jpeg','image/gif','image/webp'],true)||($info['mime']??'')!==$mime||$info[0]<1||$info[1]<1||$info[0]>4096||$info[1]>4096||$info[0]*$info[1]>8000000)bl_ui_fallback($kind);
    $bytes=@file_get_contents($file);if($bytes===false)bl_ui_fallback($kind);
    $im=@imagecreatefromstring($bytes);if(!$im)bl_ui_fallback($kind);
    imagealphablending($im,false);imagesavealpha($im,true);
    ob_start();$ok=imagepng($im);$png=ob_get_clean();imagedestroy($im);
    if(!$ok||!is_string($png)||$png==='')bl_ui_fallback($kind);
    if(session_status()===PHP_SESSION_ACTIVE)session_write_close();
    header('Content-Type: image/png');header('X-Content-Type-Options: nosniff');
    header('Cache-Control: '.($kind==='profile'?'private, no-store':'no-store'));
    header('Content-Length: '.strlen($png));echo $png;exit;
}
