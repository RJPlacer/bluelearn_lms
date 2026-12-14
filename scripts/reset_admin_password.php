<?php
// CLI only. Receives the new password via standard input, never command-line arguments.
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require_once dirname(__DIR__).'/config/bootstrap.php';
try{
    $data=json_decode(stream_get_contents(STDIN),true,512,JSON_THROW_ON_ERROR);$u=$data['username']??'';$p=$data['password']??'';
    if(!is_string($u)||trim($u)===''||strlen($u)>50||!is_string($p)||strlen($p)<14||strlen($p)>72||str_contains($p,"\0"))throw new RuntimeException('Invalid credentials.');
    $conn=bluelearn_database_connection();$hash=password_hash($p,PASSWORD_BCRYPT);unset($p,$data);
    $st=$conn->prepare('UPDATE admin_account SET password=?,login_ready=1,failed_attempts=0,last_failed=NULL WHERE username=?');$st->bind_param('ss',$hash,$u);$st->execute();$n=$st->affected_rows;$st->close();if($n!==1)throw new RuntimeException('Account not found.');
    fwrite(STDOUT,"Administrator password reset and login activated.\n");
}catch(Throwable $e){fwrite(STDERR,"Administrator reset failed. Verify username, configuration and migration 004.\n");exit(1);}
