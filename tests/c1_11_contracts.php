<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit(1);
}

require_once __DIR__.'/../src/app/Reports/PrintableReport.php';

function c111_expect(bool $condition, string $label): void {
    if (!$condition) {
        fwrite(STDERR, 'FAIL: '.$label.PHP_EOL);
        exit(1);
    }
    echo 'PASS: '.$label.PHP_EOL;
}

c111_expect(bl_printable_report('other') === null, 'unsupported report rejected');
foreach (['students', 'courses', 'tasks'] as $type) {
    $report = bl_printable_report($type);
    $syntheticRow = array_fill(0, count($report['headers']), 'Sample & course details');
    $pdf = bl_printable_report_pdf($type, $report['headers'], [$syntheticRow]);
    c111_expect(str_starts_with($pdf, '%PDF-') && str_ends_with(rtrim($pdf), '%%EOF'), $type.' report renders');
}

putenv('BLUELEARN_SMTP_HOST=127.0.0.1');
putenv('BLUELEARN_SMTP_PORT=587');
putenv('BLUELEARN_SMTP_USER=sender@example.test');
putenv('BLUELEARN_SMTP_PASSWORD=c111-synthetic-fixture');
putenv('BLUELEARN_SMTP_FROM=sender@example.test');
putenv('BLUELEARN_SMTP_FROM_NAME=BlueLearn Test');
$mail = require __DIR__.'/../src/pages/mailer.php';
$mail->addAddress('recipient@example.test');
$mail->Subject = 'BlueLearn verification';
$mail->Body = '<p>Verification fixture</p>';
c111_expect($mail->Mailer === 'smtp' && $mail->SMTPOptions['ssl']['verify_peer'], 'SMTP configured with certificate validation');
c111_expect($mail->preSend() && str_contains($mail->getSentMIMEMessage(), 'Verification fixture'), 'email factory prepares message without delivery');
