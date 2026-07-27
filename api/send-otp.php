<?php
/**
 * API Send / Resend OTP Endpoint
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

$auth = new Auth();
$pending = $auth->getPendingVerification();
$userId = null;
$email = null;
$emailInput = trim($inputData['email'] ?? '');

if ($pending) {
    $userId = $pending['user_id'];
    $email  = $pending['email'];
} elseif (!empty($_SESSION['user_id'])) {
    $userId = $_SESSION['user_id'];
    $email  = $_SESSION['user_email'] ?? '';
} elseif (!empty($emailInput)) {
    $tempUserModel = new User();
    $foundUser = $tempUserModel->findByEmail($emailInput);
    if ($foundUser) {
        $userId = $foundUser['id'];
        $email = $foundUser['email'];
        $auth->setPendingVerification($foundUser['id'], $foundUser['email']);
    }
}

if (!$userId) {
    jsonResponse('error', 'Sesi tidak ditemukan. Silakan mendaftar atau login ulang.', [
        'redirect' => baseUrl('auth/login.php')
    ], 400);
}

$userModel = new User();
$user = $userModel->findById($userId);

if (!$user) {
    jsonResponse('error', 'Pengguna tidak ditemukan.');
}

$otpManager = new OTP();

// Rate limiting check: Max 3 times in 15 minutes
if ($otpManager->checkResendLimit($userId)) {
    jsonResponse('error', 'Batas pengiriman ulang OTP tercapai (Maksimal 3 kali dalam 15 menit). Silakan tunggu beberapa saat.');
}

// Generate new OTP & Hash
$otpData = $otpManager->createOTP($userId);
$_SESSION['pending_otp_dev_code'] = $otpData['plain_otp'];

// Send Email
$mailer = new Mailer();
$mailer->sendOTP($user['email'], $user['fullname'], $otpData['plain_otp'], $otpData['minutes']);

$debugData = [];
if (env('APP_ENV') === 'development') {
    $debugData['dev_otp'] = $otpData['plain_otp'];
}

jsonResponse('success', 'Kode OTP baru telah berhasil dikirimkan ke email Anda.', [
    'email'    => $user['email'],
    'dev_info' => $debugData
]);
