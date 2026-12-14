<?php
use PHPMailer\PHPMailer\PHPMailer;
require_once dirname(__DIR__, 2) . '/dependencies/autoload.php';
require_once dirname(__DIR__, 2) . '/config/bootstrap.php';

$mail = new PHPMailer(true);
$mail->isSMTP();
$mail->SMTPDebug = 0;
$mail->SMTPAuth = true;
$mail->Host = bluelearn_config('BLUELEARN_SMTP_HOST', 'smtp.gmail.com');
$mail->Port = (int) bluelearn_config('BLUELEARN_SMTP_PORT', '587');
$mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
$mail->Username = bluelearn_config('BLUELEARN_SMTP_USER');
$mail->Password = bluelearn_config('BLUELEARN_SMTP_PASSWORD');
$mail->SMTPOptions = ['ssl' => [
    'verify_peer' => true,
    'verify_peer_name' => true,
    'allow_self_signed' => false,
]];
$mail->setFrom(bluelearn_config('BLUELEARN_SMTP_FROM', $mail->Username),
    bluelearn_config('BLUELEARN_SMTP_FROM_NAME', 'BlueLearn LMS'));
$mail->CharSet = 'UTF-8';
$mail->isHTML(true);
return $mail;
