<?php
require_once __DIR__.'/admin_security.php';
require_once dirname(__DIR__).'/app/Reports/PrintableReport.php';

bl_auth_session();
require __DIR__.'/connection.php';
$admin = bl_admin_guard($conn);
bl_admin_post();

$type = bl_auth_post('report_to_print');
$report = bl_printable_report($type);
if ($report === null) {
    bl_admin_abort(400, 'Invalid report.');
}

try {
    $rows = $conn->query($report['query']);
    try {
        $pdf = bl_printable_report_pdf($type, $report['headers'], $rows);
    } finally {
        $rows->free();
    }
} catch (Throwable $error) {
    error_log('BlueLearn: PDF report generation failed');
    bl_admin_abort(503, 'Report unavailable. Please try again later.');
}

bl_admin_log((int) $admin['id'], 'report_'.$type);
header('Content-Type: application/pdf');
header('Content-Disposition: inline; filename="'.$type.'_report.pdf"');
header('Cache-Control: private, no-store');
header('X-Content-Type-Options: nosniff');
header('Content-Length: '.strlen($pdf));
echo $pdf;
