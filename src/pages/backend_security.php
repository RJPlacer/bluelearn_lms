<?php
require_once dirname(__DIR__).'/app/Support/Http.php';
require_once __DIR__.'/auth_security.php';
function bl_backend_e($v): string { return bl_http_escape($v); }
function bl_backend_fail(int $status, string $message): void { bl_http_abort($status, $message); }
function bl_backend_image($v): string {
    if (!is_string($v) || str_contains($v,'\\') || str_starts_with($v,'//')) return '../images/profile.webp';
    $check=str_starts_with($v,'../../src/images/')?substr($v,17):$v;
    if(str_contains($check,'..') || !preg_match('~^/?[a-zA-Z0-9_ /.-]+\.(?:png|jpe?g|gif|webp)$~iD',$check)) return '../images/profile.webp';
    return $v;
}
function bl_backend_color($v,string $fallback): string {
    if(!is_string($v))return $fallback;
    if(preg_match('/^#[a-f0-9]{3}(?:[a-f0-9]{3})?$/iD',$v) || preg_match('/^rgba?\([0-9., %]+\)$/iD',$v) || in_array(strtolower($v),['black','white','gray','grey','transparent','blue','navy','aliceblue','lightgray'],true))return $v;
    return $fallback;
}
function bl_backend_text(array $input,string $key,$old,int $max): string {
    if(!array_key_exists($key,$input))return (string)$old;
    $v=$input[$key];
    if(!is_string($v)||!preg_match('//u',$v)||preg_match('/[\x00-\x1f\x7f]/',$v))throw new InvalidArgumentException('Invalid profile text.');
    $v=trim($v); if(preg_match_all('/./us',$v)>$max)throw new InvalidArgumentException('Profile field too long.');
    return $v===''?'N/A':$v;
}
function bl_backend_profile_values(array $input,array $me): array {
    $out=[];
    foreach(['fname'=>50,'mname'=>50,'lname'=>50,'number'=>20] as $k=>$max)$out[$k]=bl_backend_text($input,$k,$me[$k],$max);
    $age=$me['age'];
    if(array_key_exists('age',$input)){
        if(!is_string($input['age']) || !preg_match('/^\d{1,3}$/D',$input['age']) || (int)$input['age']>130)throw new InvalidArgumentException('Age must be between 0 and 130.');
        $age=(int)$input['age'];
    }
    $out['age']=(int)$age;
    $date=$me['birth_date'];
    if(array_key_exists('birth_date',$input)){
        $date=$input['birth_date'];
        if(!is_string($date))throw new InvalidArgumentException('Invalid birth date.');
        if($date==='')$date=null;
        else { $d=DateTimeImmutable::createFromFormat('!Y-m-d',$date); if(!$d||$d->format('Y-m-d')!==$date||$date<'1900-01-01'||$date>date('Y-m-d'))throw new InvalidArgumentException('Invalid birth date.'); }
    }
    $out['birth_date']=$date==='0000-00-00'?null:$date;
    $gender=$input['gender']??$me['gender'];
    if(!is_string($gender)||!in_array($gender,['Male','Female','N/A'],true))throw new InvalidArgumentException('Invalid gender.');
    $out['gender']=$gender;return $out;
}
function bl_backend_profile_photo(mysqli $conn,array $me,string $field,string $return): void {
    if(($_SERVER['REQUEST_METHOD']??'')!=='POST')bl_backend_fail(405,'POST required.');
    bl_auth_check_csrf();
    // Profile images are re-encoded, not copied verbatim from untrusted uploads.
    $f=$_FILES[$field]??null;$tmp=is_array($f)?($f['tmp_name']??null):null;
    if(!is_array($f)||($f['error']??null)!==UPLOAD_ERR_OK||!is_string($tmp)||!is_uploaded_file($tmp)||filesize($tmp)>2*1024*1024)bl_backend_fail(422,'Select an image of up to 2 MB.');
    if(!extension_loaded('gd')||!extension_loaded('fileinfo'))bl_backend_fail(503,'Image uploads require the PHP GD and Fileinfo extensions.');
    $mime=(new finfo(FILEINFO_MIME_TYPE))->file($tmp);$info=@getimagesize($tmp);
    if(!$info||!in_array($mime,['image/jpeg','image/png','image/gif'],true)||($info['mime']??'')!==$mime||$info[0]<1||$info[1]<1||$info[0]>4096||$info[1]>4096||$info[0]*$info[1]>8000000)bl_backend_fail(422,'Invalid or oversized image.');
    $im=@imagecreatefromstring(file_get_contents($tmp));if(!$im)bl_backend_fail(422,'Unable to decode image.');
    $dir=__DIR__.'/upload';if(!is_dir($dir)&&!mkdir($dir,0755,true))bl_backend_fail(503,'Image storage unavailable.');
    if(is_link($dir)||!is_dir($dir))bl_backend_fail(503,'Image storage unavailable.');
    $name='profile_'.bin2hex(random_bytes(16)).'.png';$file=$dir.'/'.$name;$path='upload/'.$name;
    imagealphablending($im,false);imagesavealpha($im,true);
    if(!imagepng($im,$file,6)){@unlink($file);bl_backend_fail(503,'Unable to save image.');}imagedestroy($im);
    try {
        $conn->begin_transaction();$id=(int)$me['id'];$role=$me['role'];$username=$me['username'];
        $st=$conn->prepare('SELECT id FROM users WHERE id=? AND role=? FOR UPDATE');$st->bind_param('is',$id,$role);$st->execute();$exists=$st->get_result()->fetch_assoc();$st->close();if(!$exists)throw new RuntimeException('Account unavailable.');
        $st=$conn->prepare('SELECT id FROM files WHERE username_fk=? AND role=? LIMIT 1');$st->bind_param('ss',$username,$role);$st->execute();$exists=$st->get_result()->fetch_assoc();$st->close();
        if($exists){$st=$conn->prepare('UPDATE files SET image_location=? WHERE username_fk=? AND role=?');$st->bind_param('sss',$path,$username,$role);}else{$st=$conn->prepare('INSERT INTO files (username_fk,role,image_location) VALUES (?,?,?)');$st->bind_param('sss',$username,$role,$path);}
        $st->execute();$st->close();$conn->commit();
    }catch(Throwable $e){$conn->rollback();@unlink($file);error_log('BlueLearn: profile photo update failed');bl_backend_fail(503,'Unable to update profile image.');}
    // Old images are kept until the separate upload/storage audit.
    $_SESSION['bl_profile_notice']='Profile image updated.';bl_auth_redirect($return);
}
const BL_BACKEND_DIRECTORY_SCOPE = "
    FROM enrolled_course e
    JOIN courses c ON c.id = e.course_id
    JOIN users u ON u.id = e.user_id
    WHERE c.teacher_id = ? AND u.role = 'student'";

function bl_backend_directory(mysqli $conn,int $teacher,?int $course=null): array {
    $sql='SELECT DISTINCT u.id,u.username,c.id AS course_id,c.course_name'.BL_BACKEND_DIRECTORY_SCOPE;
    if($course!==null)$sql.=' AND c.id=?';$sql.=' ORDER BY u.username,u.id,c.course_name,c.id';
    $st=$conn->prepare($sql);if($course===null)$st->bind_param('i',$teacher);else $st->bind_param('ii',$teacher,$course);$st->execute();$rows=$st->get_result()->fetch_all(MYSQLI_ASSOC);$st->close();return $rows;
}

function bl_backend_directory_page(mysqli $conn, int $teacher, string $search, int $page): array {
    $stats = $conn->execute_query(
        'SELECT COUNT(DISTINCT u.id) AS students, COUNT(DISTINCT c.id) AS courses,
                COUNT(DISTINCT u.id, c.id) AS enrollments'.BL_BACKEND_DIRECTORY_SCOPE,
        [$teacher]
    )->fetch_assoc();

    $scope = BL_BACKEND_DIRECTORY_SCOPE;
    $params = [$teacher];
    $matches = (int) $stats['enrollments'];
    if ($search !== '') {
        $pattern = '%'.strtr($search, ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
        $scope .= " AND (u.username LIKE ? ESCAPE '!' OR c.course_name LIKE ? ESCAPE '!')";
        $params = [$teacher, $pattern, $pattern];
        $matches = (int) $conn->execute_query(
            'SELECT COUNT(DISTINCT u.id, c.id)'.$scope, $params
        )->fetch_row()[0];
    }

    $pageSize = 25;
    $totalPages = max(1, (int) ceil($matches / $pageSize));
    $page = min(max(1, $page), $totalPages);
    $offset = ($page - 1) * $pageSize;
    $rows = $conn->execute_query(
        'SELECT DISTINCT u.id, u.username, c.id AS course_id, c.course_name'.$scope.
        ' ORDER BY u.username, u.id, c.course_name, c.id LIMIT ? OFFSET ?',
        [...$params, $pageSize, $offset]
    )->fetch_all(MYSQLI_ASSOC);

    return compact('stats', 'matches', 'page', 'totalPages', 'offset', 'rows');
}
