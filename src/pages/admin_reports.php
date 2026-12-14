<?php
require_once __DIR__.'/admin_security.php';
bl_auth_session(); require __DIR__.'/connection.php';
$admin=bl_admin_guard($conn);
if (($_SERVER['REQUEST_METHOD']??'')!=='GET') { header('Allow: GET'); bl_admin_abort(405,'GET required.'); }
header('Cache-Control: no-store, private');
require_once dirname(__DIR__).'/app/Reports/Analytics.php';
$q=is_string($_GET['q']??null)?trim($_GET['q']):'';
// Bound by bytes without splitting a valid UTF-8 sequence.
if (strlen($q)>200 || !preg_match('//u',$q)) $q='';
$page=filter_var($_GET['page']??1,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>1000000]])?:1;
try { $data=bl_b7_load($conn,$q,$page); }
catch(Throwable $e) { error_log('BlueLearn: analytics query failed'); bl_admin_abort(503,'Reports are temporarily unavailable.'); }
require dirname(__DIR__).'/app/Views/ReportsAnalytics.php';
