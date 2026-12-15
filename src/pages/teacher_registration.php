<?php
require_once __DIR__.'/registration_security.php';
bl_auth_session();
$registrationRole = 'teacher';
require dirname(__DIR__).'/app/Views/Registration.php';
