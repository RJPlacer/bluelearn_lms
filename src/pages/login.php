<?php
require_once dirname(__DIR__).'/app/Support/Frontend.php';
require_once __DIR__ . '/auth_security.php';
bl_auth_session();

$loginRole='student';
require dirname(__DIR__).'/app/Views/SignIn.php';
