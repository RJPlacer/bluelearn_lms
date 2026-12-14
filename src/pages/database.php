<?php
require_once dirname(__DIR__, 2) . '/config/bootstrap.php';
$mysqli = bluelearn_database_connection();
return $mysqli;
