<?php
require_once __DIR__ . '/Config.php';
// A4: reusable connection constructor; throws rather than terminating CLI diagnostics.
function bluelearn_open_database(): mysqli {
    $port = filter_var(bluelearn_config('BLUELEARN_DB_PORT', '3306'), FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1, 'max_range' => 65535]]);
    if ($port === false) { throw new RuntimeException('Invalid database port'); }
    $conn = new mysqli(
        bluelearn_config('BLUELEARN_DB_HOST', '127.0.0.1'),
        bluelearn_config('BLUELEARN_DB_USER'),
        bluelearn_config('BLUELEARN_DB_PASSWORD'),
        bluelearn_config('BLUELEARN_DB_NAME', 'lmsdb'),
        $port
    );
    if ($conn->connect_errno || !$conn->set_charset('utf8mb4')) {
        throw new RuntimeException('Database unavailable');
    }
    return $conn;
}
function bluelearn_database_connection(): mysqli {
    try { return bluelearn_open_database(); }
    catch (Throwable $e) {
        error_log('BlueLearn: database connection failed');
        http_response_code(503);
        exit('Database unavailable. Contact the administrator.');
    }
}
