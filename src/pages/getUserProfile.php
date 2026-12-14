<?php
require_once dirname(__DIR__).'/app/Support/Frontend.php';
require_once __DIR__.'/backend_security.php';
require_once __DIR__ . '/auth_security.php';
bl_auth_session();
if (!isset($conn) || !($conn instanceof mysqli)) { require __DIR__ . '/connection.php'; }
$row = bl_session_guard($conn);
$role = $row['role']; $username = $row['username'];
$profileStmt=$conn->prepare('SELECT image_location FROM files WHERE username_fk=? AND role=? LIMIT 1');
$profileStmt->bind_param('ss',$username,$role); $profileStmt->execute();
$profileRow=$profileStmt->get_result()->fetch_assoc(); $profileStmt->close();
$location=bl_ui_profile_url();
$email=$row['email']; $created_at=$row['created_at']; $fname=$row['fname']; $mname=$row['mname']; $lname=$row['lname'];
$number=$row['number']; $age=$row['age']; $gender=$row['gender']; $birth_date=$row['birth_date'];
// Never export password hashes to view variables.
