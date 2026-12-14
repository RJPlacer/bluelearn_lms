<?php
// A4: configuration provider. Environment overrides the ignored local file.
function bluelearn_config(string $key, ?string $default = null): string {
    $value = getenv($key);
    if ($value !== false) { return $value; }
    static $local = null;
    if ($local === null) {
        $path = dirname(__DIR__, 3) . '/config/local.php';
        $local = is_file($path) ? require $path : [];
        if (!is_array($local)) { throw new RuntimeException('Invalid local configuration'); }
    }
    if (array_key_exists($key, $local)) { return (string) $local[$key]; }
    if ($default !== null) { return $default; }
    throw new RuntimeException('Missing configuration: ' . $key);
}
