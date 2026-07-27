<?php
/**
 * PHPMailer & SMTP Configuration
 * Sigma OTP System
 */

require_once __DIR__ . '/config.php';

return [
    'host'       => env('MAIL_HOST', 'smtp.gmail.com'),
    'port'       => env('MAIL_PORT', 587),
    'username'   => env('MAIL_USERNAME', ''),
    'password'   => env('MAIL_PASSWORD', ''),
    'encryption' => env('MAIL_ENCRYPTION', 'tls'), // tls or ssl
    'from'       => [
        'address' => env('MAIL_FROM_ADDRESS', 'no-reply@sigma-otp.com'),
        'name'    => env('MAIL_FROM_NAME', 'Sigma OTP Security')
    ],
    'debug'      => env('APP_ENV') === 'development' ? 0 : 0 // 0 = off, 2 = verbose
];
