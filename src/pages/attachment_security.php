<?php
require_once __DIR__.'/course_security.php';
function bl_attachment_kind($kind): ?array {
    if (!is_string($kind)) return null;
    return ['lesson'=>['lessons','lesson_uploads'], 'task'=>['tasks','admin_uploads'], 'submission'=>['task_submissions','student_uploads']][$kind] ?? null;
}
function bl_attachment_name($stored,string $kind): ?string {
    $info=bl_attachment_kind($kind);
    if (!$info || !is_string($stored) || strlen($stored)>255 || preg_match('~[\x00-\x1f\x7f\\\\]~',$stored)) return null;
    if (str_starts_with($stored,'private/')) return bl_private_key($stored,$info[1]);
    // Accept only known relative database paths, never URLs or paths supplied by a request.
    $prefix='~^(?:(?:src/pages/|src/)?uploads/|src/pages/|src/)?'.preg_quote($info[1],'~').'/([^/]+)$~uD';
    if (!preg_match($prefix,$stored,$m)) return null;
    $name=$m[1];
    if (str_contains($name,'..') || preg_match('~[<>:"|?*%]~u',$name) || !preg_match('~^[\pL\pN _().,\[\]-]+\.(?:pdf|docx|pptx|xlsx|jpe?g|png|txt)$~iuD',$name)) return null;
    return $name;
}
function bl_attachment_same_path(string $a,string $b): bool {
    $a=str_replace('\\','/',$a); $b=str_replace('\\','/',$b);
    return PHP_OS_FAMILY==='Windows' ? strcasecmp($a,$b)===0 : $a===$b;
}
function bl_attachment_path($stored,string $kind,string $root): ?string {
    $name=bl_attachment_name($stored,$kind); if ($name===null) return null;
    $info=bl_attachment_kind($kind); $dir=$info[1];
    if (str_starts_with($stored,'private/')) return bl_private_path($stored,$dir,$root);
    $root=realpath($root); if ($root===false) return null;
    // The old repository used uploads/<type>; previous installers use src/pages/<type>.
    // Fail closed if duplicate names exist in multiple locations rather than guessing.
    $matches=[];
    foreach (['src/pages/','uploads/','','src/','src/uploads/','src/pages/uploads/'] as $base) {
        $expected=$root.DIRECTORY_SEPARATOR.$base.$dir;
        $actual=realpath($expected);
        if ($actual===false || !bl_attachment_same_path($actual,$expected) || !is_dir($actual) || is_link($expected)) continue;
        $candidate=$actual.DIRECTORY_SEPARATOR.$name;
        $real=realpath($candidate);
        if ($real===false || !bl_attachment_same_path($real,$candidate) || is_link($candidate) || !is_file($real) || !is_readable($real)) continue;
        $matches[$real]=$real;
    }
    return count($matches)===1 ? reset($matches) : null;
}
function bl_attachment_record(mysqli $conn,string $kind,int $id,array $me): ?array {
    // Fixed query variants: the requested ID never chooses a table or a filesystem path.
    $role=$me['role']; $uid=(int)$me['id'];
    if (!in_array($role,['student','teacher'],true)) return null;
    if ($kind==='lesson' || $kind==='task') {
        $sql=$kind==='lesson' ? 'SELECT l.file_path,l.published,c.id AS course_id,c.teacher_id FROM lessons l JOIN courses c ON c.id=l.course_id WHERE l.id=?' : 'SELECT t.file_path,t.published,c.id AS course_id,c.teacher_id FROM tasks t JOIN courses c ON c.id=t.course_id WHERE t.id=?';
    } elseif ($kind==='submission') {
        $sql='SELECT s.file_path,s.user_id,c.id AS course_id,c.teacher_id FROM task_submissions s JOIN tasks t ON t.id=s.task_id JOIN courses c ON c.id=t.course_id WHERE s.id=?';
    } else { return null; }
    $st=$conn->prepare($sql); $st->bind_param('i',$id); $st->execute(); $row=$st->get_result()->fetch_assoc(); $st->close();
    if (!$row) return null;
    if ($role==='teacher') {
        if ((int)$row['teacher_id']!==$uid) return null;
        if ($kind==='submission' && !$conn->execute_query(
            'SELECT 1 FROM enrolled_course WHERE course_id=? AND user_id=? LIMIT 1',
            [$row['course_id'],$row['user_id']]
        )->fetch_row()) return null;
    }
    else {
        if ($kind==='submission' && (int)$row['user_id']!==$uid) return null;
        if ($kind!=='submission' && (int)$row['published']!==1) return null;
        $course=(int)$row['course_id'];
        $st=$conn->prepare('SELECT 1 FROM enrolled_course WHERE course_id=? AND user_id=? LIMIT 1'); $st->bind_param('ii',$course,$uid); $st->execute(); $allowed=$st->get_result()->fetch_row(); $st->close();
        if (!$allowed) return null;
    }
    // Old filename-based uploads sometimes reused or overwrote a file. Do not serve ambiguous records.
    $name=bl_attachment_name($row['file_path'],$kind); if ($name===null) return null;
    $queries=[
      'lesson'=>"SELECT COUNT(*) FROM lessons WHERE SUBSTRING_INDEX(REPLACE(file_path,CHAR(92),'/'),'/',-1)=?",
      'task'=>"SELECT COUNT(*) FROM tasks WHERE SUBSTRING_INDEX(REPLACE(file_path,CHAR(92),'/'),'/',-1)=?",
      'submission'=>"SELECT COUNT(*) FROM task_submissions WHERE SUBSTRING_INDEX(REPLACE(file_path,CHAR(92),'/'),'/',-1)=?"
    ];
    $st=$conn->prepare($queries[$kind]); $st->bind_param('s',$name); $st->execute(); $count=$st->get_result()->fetch_row(); $st->close();
    if ((int)$count[0]!==1) return null;
    return $row;
}
