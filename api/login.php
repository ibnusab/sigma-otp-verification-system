<?php
/**
 * API Login Endpoint
 * Sigma OTP System
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../classes/User.php';
require_once __DIR__ . '/../classes/OTP.php';
require_once __DIR__ . '/../classes/Mailer.php';
require_once __DIR__ . '/../classes/Auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse('error', 'Metode request tidak diizinkan.', [], 405);
}

$inputData = json_decode(file_get_contents('php://input'), true) ?? $_POST;

$csrfToken = $inputData['csrf_token'] ?? '';
if (!verifyCsrfToken($csrfToken)) {
    jsonResponse('error', 'Token CSRF tidak valid.', [], 403);
}

$email    = sanitize($inputData['email'] ?? '');
$password = $inputData['password'] ?? '';

if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    jsonResponse('error', 'Silakan masukkan alamat email yang valid.');
}

if (empty($password)) {
    jsonResponse('error', 'Kata sandi wajib diisi.');
}

$userModel = new User();
$ipAddress = Auth::getClientIp();
$userAgent = Auth::getUserAgent();

$user = $userModel->findByEmail($email);

if (!$user || !$userModel->verifyPassword($password, $user['password'])) {
    if ($user) {
        $userModel->logLogin($user['id'], $ipAddress, $userAgent, 'failed');
    } else {
        $userModel->logLogin(null, $ipAddress, $userAgent, 'failed');
    }
    jsonResponse('error', 'Email atau kata sandi yang Anda masukkan salah.');
}

// Check user status
if ($user['status'] !== 'active') {
    jsonResponse('error', 'Akun Anda saat ini dinonaktifkan atau diblokir.');
}

$auth = new Auth();

// Check if user is unverified
if ((int)$user['is_verified'] === 0) {
    // Generate new OTP & Send
    $otpManager = new OTP();
    $otpData = $otpManager->createOTP($user['id']);

    $mailer = new Mailer();
    $mailer->sendOTP($user['email'], $user['fullname'], $otpData['plain_otp'], $otpData['minutes']);

    $auth->setPendingVerification($user['id'], $user['email'], $otpData['plain_otp']);
    $userModel->logLogin($user['id'], $ipAddress, $userAgent, 'otp_pending');

    $debugData = [];
    if (env('APP_ENV') === 'development') {
        $debugData['dev_otp'] = $otpData['plain_otp'];
    }

    jsonResponse('warning', 'Akun Anda belum diverifikasi. Kami telah mengirimkan kode OTP baru ke email Anda.', [
        'redirect'     => baseUrl('auth/verify.php'),
        'needs_verify' => true,
        'dev_info'     => $debugData
    ]);
}

// Login successful
$userModel->logLogin($user['id'], $ipAddress, $userAgent, 'success');
$auth->loginUser($user);
$auth->clearPendingVerification();

jsonResponse('success', 'Login berhasil! Mengalihkan ke dashboard...', [
    'redirect' => baseUrl('dashboard.php')
]);
