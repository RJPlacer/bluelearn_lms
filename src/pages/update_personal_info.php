<?php
require_once __DIR__.'/backend_security.php';bl_auth_session();require __DIR__.'/connection.php';$me=bl_session_guard($conn);
if(($_SERVER['REQUEST_METHOD']??'')!=='POST'){header('Allow: POST');bl_backend_fail(405,'POST required.');}
bl_auth_check_csrf();$return=$me['role']==='teacher'?'teacher_account_settings.php':'account_settings.php';
try{$v=bl_backend_profile_values($_POST,$me);}catch(InvalidArgumentException $e){$_SESSION['bl_profile_notice']=$e->getMessage();bl_auth_redirect($return);}
$id=(int)$me['id'];$role=$me['role'];
try{$st=$conn->prepare('UPDATE users SET fname=?,mname=?,lname=?,number=?,birth_date=?,age=?,gender=? WHERE id=? AND role=?');$st->bind_param('sssssisis',$v['fname'],$v['mname'],$v['lname'],$v['number'],$v['birth_date'],$v['age'],$v['gender'],$id,$role);$st->execute();$st->close();$_SESSION['bl_profile_notice']='Personal information updated.';}catch(Throwable $e){error_log('BlueLearn: profile update failed');$_SESSION['bl_profile_notice']='Unable to update profile. Please try again.';}
bl_auth_redirect($return);
