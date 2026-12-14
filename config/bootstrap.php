<?php
// Phase A1.1: environment variables or a private, ignored local configuration.
function bluelearn_config(string $key, ?string $default = null): string {
    $value = getenv($key);
    if ($value !== false) { return $value; }
    static $local = null;
    if ($local === null) {
        $path = __DIR__ . '/local.php';
        $local = is_file($path) ? require $path : [];
        if (!is_array($local)) { throw new RuntimeException('Invalid local configuration'); }
    }
    if (array_key_exists($key, $local)) { return (string) $local[$key]; }
    if ($default !== null) { return $default; }
    throw new RuntimeException('Missing configuration: ' . $key);
}

function bluelearn_database_connection(): mysqli {
    try {
        $conn = new mysqli(
            bluelearn_config('BLUELEARN_DB_HOST', '127.0.0.1'),
            bluelearn_config('BLUELEARN_DB_USER'),
            bluelearn_config('BLUELEARN_DB_PASSWORD'),
            bluelearn_config('BLUELEARN_DB_NAME', 'lmsdb'),
            (int) bluelearn_config('BLUELEARN_DB_PORT', '3306')
        );
        if ($conn->connect_errno || !$conn->set_charset('utf8mb4')) {
            throw new RuntimeException('Database unavailable');
        }
        return $conn;
    } catch (Throwable $e) {
        error_log('BlueLearn: database connection failed');
        http_response_code(503);
        exit('Database unavailable. Contact the administrator.');
    }
}
