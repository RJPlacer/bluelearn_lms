<?php
// Copy to local.php (ignored by Git). Use a dedicated DB user in production.
return [
    'BLUELEARN_DB_HOST' => '127.0.0.1',
    'BLUELEARN_DB_PORT' => '3306',
    'BLUELEARN_DB_NAME' => 'lmsdb',
    'BLUELEARN_DB_USER' => 'replace_me',
    'BLUELEARN_DB_PASSWORD' => 'replace_me',
    'BLUELEARN_SMTP_HOST' => 'smtp.gmail.com',
    'BLUELEARN_SMTP_PORT' => '587',
    'BLUELEARN_SMTP_USER' => 'replace_me',
    'BLUELEARN_SMTP_PASSWORD' => 'replace_me',
    'BLUELEARN_SMTP_FROM' => 'replace_me',
    'BLUELEARN_SMTP_FROM_NAME' => 'BlueLearn LMS',
];
