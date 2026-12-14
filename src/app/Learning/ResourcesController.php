<?php
if(!isset($resourceRole)||!in_array($resourceRole,['student','teacher'],true)){http_response_code(403);exit('Forbidden');}
require_once dirname(__DIR__,2).'/pages/course_security.php';
require_once __DIR__.'/Resources.php';
bl_auth_session();require dirname(__DIR__,2).'/pages/connection.php';
$me=bl_session_guard($conn,$resourceRole);
header('Cache-Control: private, no-store');
if(($_SERVER['REQUEST_METHOD']??'')!=='GET'){header('Allow: GET');bl_course_abort(405,'GET required.');}
$kind=bl_resources_kind($_GET['kind']??null);$search=bl_resources_search($_GET['q']??null);$page=bl_resources_page($_GET['page']??null);
try{$resources=bl_resources_items($conn,$resourceRole,(int)$me['id'],$kind,$search,$page);}
catch(Throwable $e){error_log('BlueLearn: resource library query failed');bl_course_abort(503,'Resource library temporarily unavailable.');}
$conn->close();require dirname(__DIR__).'/Views/ResourceLibrary.php';
