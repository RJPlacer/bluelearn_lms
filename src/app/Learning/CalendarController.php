<?php
if(!isset($calendarRole)||!in_array($calendarRole,['student','teacher'],true)){http_response_code(403);exit('Forbidden');}
require_once dirname(__DIR__,2).'/pages/course_security.php';
require_once __DIR__.'/Calendar.php';
bl_auth_session();require dirname(__DIR__,2).'/pages/connection.php';
$me=bl_session_guard($conn,$calendarRole);
header('Cache-Control: private, no-store');
if(($_SERVER['REQUEST_METHOD']??'')!=='GET'){header('Allow: GET');bl_course_abort(405,'GET required.');}
try{
    $rs=$conn->query('SELECT CURRENT_DATE() AS today');$today=(string)$rs->fetch_assoc()['today'];$rs->close();
    if(bl_calendar_date($today,'')==='')throw new RuntimeException('Invalid database date');
    $month=bl_calendar_month($_GET['month']??null,$today);
    [$first,$next]=bl_calendar_bounds($month);
    $defaultDay=substr($today,0,7)===$month?$today:$first->format('Y-m-d');
    $day=bl_calendar_date($_GET['day']??null,$defaultDay);
    if(substr($day,0,7)!==$month)$day=$defaultDay;
    $kind=bl_calendar_kind($_GET['kind']??null);$page=bl_calendar_page($_GET['page']??null);
    $id=(int)$me['id'];$counts=[];
    foreach(bl_calendar_rows($conn,$calendarRole,$id,$kind,$first->format('Y-m-d'),$next->format('Y-m-d'),true) as $row)$counts[$row['day']]=(int)$row['total'];
    $dayEnd=(new DateTimeImmutable($day,new DateTimeZone('UTC')))->modify('+1 day')->format('Y-m-d');
    $rows=bl_calendar_rows($conn,$calendarRole,$id,$kind,$day,$dayEnd,false,$page);
    $more=count($rows)>30&&$page<10000;$rows=array_slice($rows,0,30);
}catch(Throwable $e){error_log('BlueLearn: calendar query failed');bl_course_abort(503,'Calendar temporarily unavailable.');}
$conn->close();require dirname(__DIR__).'/Views/AcademicCalendar.php';
