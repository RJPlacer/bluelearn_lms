<?php
require_once dirname(__DIR__).'/app/Support/Frontend.php';
if(($_SERVER['REQUEST_METHOD']??'')!=='GET'){header('Allow: GET');http_response_code(405);exit;}
$kind=$_GET['kind']??null;
if(!in_array($kind,['logo','slide'],true)){http_response_code(400);exit;}
$id=0;if($kind==='slide'){
    $raw=$_GET['id']??null;if(!is_string($raw)||!preg_match('/^[1-9][0-9]{0,9}$/D',$raw)||(int)$raw>2147483647){http_response_code(400);exit;}$id=(int)$raw;
}
require __DIR__.'/connection.php';
try {
    if($kind==='logo'){$row=$conn->query('SELECT file_path AS path FROM lms_logo ORDER BY id LIMIT 1')->fetch_assoc();}
    else{$st=$conn->prepare('SELECT image_path AS path FROM slideshow WHERE id=?');$st->bind_param('i',$id);$st->execute();$row=$st->get_result()->fetch_assoc();$st->close();}
}catch(Throwable $e){error_log('BlueLearn: branding image lookup failed');$row=null;}
bl_ui_send_image($row['path']??null,$kind);
