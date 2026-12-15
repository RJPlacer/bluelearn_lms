<?php
// Build the PDF engine's bundled font metrics during deployment, never during a web request.
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit(1);
}

$package = dirname(__DIR__).'/dependencies/tecnickcom/tc-lib-pdf-font';
$required = ['helvetica.json', 'helveticab.json', 'helveticai.json', 'helveticabi.json'];
$ready = static function () use ($package, $required): bool {
    foreach ($required as $font) {
        $path = $package.'/target/fonts/core/'.$font;
        if (!is_file($path) || !is_readable($path)) {
            return false;
        }
        $data = json_decode((string) file_get_contents($path), true);
        if (!is_array($data) || $data === []) {
            return false;
        }
    }
    return true;
};

if ($ready()) {
    echo "PDF report fonts are ready.\n";
    exit(0);
}
$builder = $package.'/util/build_fonts.php';
if (!is_file($builder)) {
    fwrite(STDERR, "PDF library is not installed. Run composer install first.\n");
    exit(1);
}
$process = proc_open([PHP_BINARY, $builder], [STDIN, STDOUT, STDERR], $pipes, $package);
if (!is_resource($process)) {
    fwrite(STDERR, "Unable to launch PDF font preparation.\n");
    exit(1);
}
$code = proc_close($process);
if ($code !== 0 || !$ready()) {
    fwrite(STDERR, "PDF font preparation failed. Run composer pdf-fonts to retry before using reports.\n");
    exit(1);
}
echo "PDF report fonts are ready.\n";
