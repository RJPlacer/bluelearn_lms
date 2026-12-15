<?php
// Synthetic report data only; never uses a database or a web request.
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit(1);
}
require_once __DIR__.'/../src/app/Reports/PrintableReport.php';

$directory = $argv[1] ?? '';
if (!is_dir($directory) || !is_writable($directory)) {
    fwrite(STDERR, "Supply an existing writable fixture directory.\n");
    exit(1);
}
foreach (['students', 'courses', 'tasks'] as $type) {
    $report = bl_printable_report($type);
    $rows = [];
    for ($i = 1; $i <= 65; $i++) {
        $row = array_fill(0, count($report['headers']), 'Sample & course <detail>');
        $row[0] = 'ROW-'.$i;
        $row[1] = 'José Peña';
        $rows[] = $row;
    }
    foreach (['full' => $rows, 'empty' => []] as $kind => $data) {
        $pdf = bl_printable_report_pdf($type, $report['headers'], $data);
        if (!str_starts_with($pdf, '%PDF-') || !str_ends_with(rtrim($pdf), '%%EOF')
            || file_put_contents($directory.'/'.$type.'-'.$kind.'.pdf', $pdf) !== strlen($pdf)) {
            fwrite(STDERR, "Unable to generate $type $kind fixture.\n");
            exit(1);
        }
    }
}
