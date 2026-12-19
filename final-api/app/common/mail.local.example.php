<?php
declare(strict_types=1);

// Copy this file to mail.local.php and fill in your own SMTP account.
// mail.local.php is ignored by git. Never put real credentials in this example.
return [
    'host' => 'smtp.gmail.com',
    'port' => 587,
    'encryption' => 'tls', // tls (STARTTLS, port 587), ssl (port 465) or none (local test server only)
    'username' => 'your-account@gmail.com',
    'password' => 'your-app-password',
    'from_address' => 'your-account@gmail.com',
    'from_name' => 'Quản lý giảng đường',
];
