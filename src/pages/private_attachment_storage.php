<?php
// A1.4b: private academic storage. No request may choose the storage root.
function bl_private_normal(string $p): string {
    $p=rtrim(str_replace('\\','/',$p),'/');
    return PHP_OS_FAMILY==='Windows'?strtolower($p):$p;
}
function bl_private_within(string $p,string $base): bool {
    $p=bl_private_normal($p); $base=bl_private_normal($base);
    return $p===$base || str_starts_with($p,$base.'/');
}
function bl_private_root(string $project): string {
    $project=realpath($project);
    if ($project===false) throw new RuntimeException('Project path unavailable');
    $storage=$project.DIRECTORY_SEPARATOR.'storage';
    $root=$storage.DIRECTORY_SEPARATOR.'private';
    // The installer creates these directories and protects them at the Apache layer.
    foreach ([$storage,$root] as $p) {
        $actual=realpath($p);
        if ($actual===false || !is_dir($p) || is_link($p) || bl_private_normal($actual)!==bl_private_normal($p)) throw new RuntimeException('Private storage directory missing or unsafe');
    }
    $guard=$storage.DIRECTORY_SEPARATOR.'.htaccess';
    if (is_link($guard) || !is_file($guard) || trim(str_replace("\r\n","\n",(string)file_get_contents($guard)))!=="# BlueLearn A1.4b rev2: no HTTP access to private storage.\nRequire all denied") throw new RuntimeException('Private storage guard missing or changed');
    return $root;
}
function bl_private_dir(string $project,string $dir,bool $create=false): ?string {
    if (!in_array($dir,['lesson_uploads','admin_uploads','student_uploads'],true)) return null;
    $root=bl_private_root($project);
    $p=$root.DIRECTORY_SEPARATOR.$dir;
    if (is_link($p)) return null;
    if (!is_dir($p)) {
        if (!$create || (!@mkdir($p,0700) && !is_dir($p))) return null;
    }
    $real=realpath($p);
    if ($real===false || bl_private_normal($real)!==bl_private_normal($p) || is_link($p)) return null;
    return $real;
}
function bl_private_key($key,string $dir): ?string {
    if (!is_string($key) || !in_array($dir,['lesson_uploads','admin_uploads','student_uploads'],true)) return null;
    $pattern='~^private/'.preg_quote($dir,'~').'/([a-f0-9]{48}\.(?:pdf|docx|pptx|xlsx|jpe?g|png|txt))$~D';
    if (!preg_match($pattern,$key,$m)) return null;
    if ($dir==='lesson_uploads' && !preg_match('~\.(pdf|docx|pptx)$~D',$m[1])) return null;
    return $m[1];
}
function bl_private_path($key,string $dir,string $project): ?string {
    $name=bl_private_key($key,$dir); if ($name===null) return null;
    $base=bl_private_dir($project,$dir); if ($base===null) return null;
    $path=$base.DIRECTORY_SEPARATOR.$name; $real=realpath($path);
    if ($real===false || is_link($path) || bl_private_normal($real)!==bl_private_normal($path) || !is_file($real) || !is_readable($real)) return null;
    return $real;
}
function bl_private_discard(?string $key,string $dir): void {
    try { $path=bl_private_path($key,$dir,dirname(__DIR__,2)); if ($path!==null) @unlink($path); }
    catch (Throwable $e) { error_log('BlueLearn: private attachment cleanup failed'); }
}
function bl_private_office_valid(string $path,string $ext): bool {
    $required=['docx'=>'word/document.xml','pptx'=>'ppt/presentation.xml','xlsx'=>'xl/workbook.xml'];
    if (!isset($required[$ext])) return false;
    if (!class_exists('ZipArchive')) bl_course_abort(503,'Office attachments require the PHP zip extension.');
    $z=new ZipArchive(); if ($z->open($path,ZipArchive::CHECKCONS)!==true) return false;
    try {
        if ($z->numFiles<2 || $z->numFiles>4096 || $z->locateName('[Content_Types].xml')===false || $z->locateName($required[$ext])===false) return false;
        $total=0; $seen=[];
        for ($i=0;$i<$z->numFiles;$i++) {
            $s=$z->statIndex($i); if ($s===false) return false;
            $n=$s['name']; $size=$s['size']; $lower=strtolower($n);
            if ($n==='' || preg_match('~[\x00-\x1f\x7f\\\\:]~',$n) || str_starts_with($n,'/') || preg_match('~(?:^|/)\.\.?(/|$)~',$n) || isset($seen[$lower])) return false;
            $seen[$lower]=true;
            if (preg_match('~(?:^|/)(?:vbaproject\.bin|vbadata\.xml|activex|embeddings)(?:/|$)~i',$n)) return false;
            if (($s['encryption_method']??0)!==0 || $size<0 || $size>64*1024*1024) return false;
            $total+=$size; if ($total>128*1024*1024) return false;
            $ops=0;$attrs=0;
            if ($z->getExternalAttributesIndex($i,$ops,$attrs) && $ops===3 && (($attrs>>16)&0170000)===0120000) return false;
        }
        return true;
    } finally { $z->close(); }
}
function bl_private_valid_content(string $path,string $ext,string $dir): bool {
    $types=['pdf'=>['application/pdf'],'docx'=>['application/zip','application/vnd.openxmlformats-officedocument.wordprocessingml.document'],'pptx'=>['application/zip','application/vnd.openxmlformats-officedocument.presentationml.presentation'],'xlsx'=>['application/zip','application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],'jpg'=>['image/jpeg'],'jpeg'=>['image/jpeg'],'png'=>['image/png'],'txt'=>['text/plain']];
    if (!isset($types[$ext]) || ($dir==='lesson_uploads' && !in_array($ext,['pdf','docx','pptx'],true))) return false;
    if (!class_exists('finfo')) bl_course_abort(503,'PHP fileinfo extension required.');
    $mime=(new finfo(FILEINFO_MIME_TYPE))->file($path);
    if (!in_array($mime,$types[$ext],true)) return false;
    if (in_array($ext,['docx','pptx','xlsx'],true)) return bl_private_office_valid($path,$ext);
    if ($ext==='pdf') return str_starts_with((string)file_get_contents($path,false,null,0,5),'%PDF-');
    if ($ext==='txt') { $data=file_get_contents($path); return $data!==false && !str_contains($data,"\0"); }
    $info=@getimagesize($path);
    return is_array($info) && ($info['mime']??'')===$mime && $info[0]>0 && $info[1]>0 && $info[0]*$info[1]<=40000000;
}
function bl_private_upload(string $field,string $dir,bool $required): ?string {
    $f=$_FILES[$field]??null;
    if ($f===null || (is_array($f)&&($f['error']??null)===UPLOAD_ERR_NO_FILE)) {
        if ($required) bl_course_abort(422,'An attachment is required.'); return null;
    }
    if (!is_array($f) || ($f['error']??null)!==UPLOAD_ERR_OK || !is_string($f['name']??null) || !is_string($f['tmp_name']??null) || !is_uploaded_file($f['tmp_name'])) bl_course_abort(422,'Invalid upload or PHP upload limit exceeded.');
    $size=filesize($f['tmp_name']);
    if ($size===false || $size<1 || $size>20*1024*1024) bl_course_abort(422,'Attachment must be at most 20 MB.');
    $ext=strtolower(pathinfo($f['name'],PATHINFO_EXTENSION));
    if (!bl_private_valid_content($f['tmp_name'],$ext,$dir)) bl_course_abort(422,'Invalid attachment type or unsafe document structure.');
    $base=bl_private_dir(dirname(__DIR__,2),$dir,true);
    if ($base===null || !is_writable($base)) throw new RuntimeException('Private attachment storage unavailable');
    $name=bin2hex(random_bytes(24)).'.'.$ext;
    $path=$base.DIRECTORY_SEPARATOR.$name;
    // Exclusive reservation prevents accidental overwrites; no untrusted name reaches disk.
    $reservation=@fopen($path,'xb'); if ($reservation===false) throw new RuntimeException('Could not reserve attachment');
    fclose($reservation);
    if (!move_uploaded_file($f['tmp_name'],$path)) { @unlink($path); throw new RuntimeException('Attachment upload failed'); }
    @chmod($path,0600);
    return 'private/'.$dir.'/'.$name;
}
