<?php
declare(strict_types=1);

// Check the mail settings: php tools/send_test_mail.php you@example.com
// Sends both templates with sample data. Command line only, never over HTTP.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../app/common/mail.php';
require_once __DIR__ . '/../app/common/mail_templates.php';

date_default_timezone_set('Asia/Ho_Chi_Minh');
$to = $argv[1] ?? '';
if ($to === '') {
    fwrite(STDERR, "Usage: php tools/send_test_mail.php <recipient>\n");
    exit(2);
}

$mails = [
    'No11 new password' => new_password_mail('Giáo vụ Demo', 'MauThu1234'),
    'No12 activation' => activation_mail('Giáo vụ Demo', 'http://localhost:5173/activate?token=mau-thu'),
];
$failed = false;
foreach ($mails as $label => [$subject, $body]) {
    $sent = send_mail($to, $subject, $body);
    $failed = $failed || !$sent;
    echo $label . ': ' . ($sent ? 'accepted by the SMTP server' : 'FAILED, see the PHP error log') . "\n";
}
exit($failed ? 1 : 0);
