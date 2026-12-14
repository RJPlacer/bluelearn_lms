<?php
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
require_once dirname(__DIR__).'/src/app/Support/Frontend.php';
require_once dirname(__DIR__).'/config/bootstrap.php';
$conn=bluelearn_database_connection();
// Report aggregate availability only, never filenames, personal details or credentials.
foreach(['logo'=>'SELECT file_path AS path FROM lms_logo','slide'=>'SELECT image_path AS path FROM slideshow','profile'=>'SELECT image_location AS path FROM files'] as $kind=>$sql){
    $total=0;$ready=0;$missing=0;$invalid=0;
    $r=$conn->query($sql);
    while($row=$r->fetch_assoc()){
        $total++;$f=bl_ui_resolve($row['path'],$kind);
        if($f===null){$missing++;continue;}
        $size=@filesize($f);$info=@getimagesize($f);
        if($size===false||$size<1||$size>8*1024*1024||!$info||!in_array($info['mime']??'',['image/png','image/jpeg','image/gif','image/webp'],true)||$info[0]>4096||$info[1]>4096||$info[0]*$info[1]>8000000){$invalid++;continue;}
        $ready++;
    }
    $r->close();echo strtoupper($kind).": records=$total; resolvable raster files=$ready; missing/ambiguous=$missing; invalid/oversized=$invalid".PHP_EOL;
}
$conn->close();echo 'Unavailable records use packaged fallbacks; replace missing original images through the appropriate authenticated UI.'.PHP_EOL;
