<?php
/**
 * API Register Endpoint
 * Sigma OTP System
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../classes/User.php';
require_once __DIR__ . '/../classes/OTP.php';
require_once __DIR__ . '/../classes/Mailer.php';
require_once __DIR__ . '/../classes/Auth.php';

// Only allow POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse('error', 'Metode request tidak diizinkan.', [], 405);
}

// Get JSON or Form POST data
$inputData = json_decode(file_get_contents('php://input'), true) ?? $_POST;

// Verify CSRF
$csrfToken = $inputData['csrf_token'] ?? '';
if (!verifyCsrfToken($csrfToken)) {
    jsonResponse('error', 'Token CSRF tidak valid atau telah kadaluarsa.', [], 403);
}

$fullname        = sanitize($inputData['fullname'] ?? '');
$email           = sanitize($inputData['email'] ?? '');
$password        = $inputData['password'] ?? '';
$confirmPassword = $inputData['confirm_password'] ?? '';

// Backend Validation
if (empty($fullname)) {
    jsonResponse('error', 'Nama lengkap wajib diisi.');
}

if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    jsonResponse('error', 'Alamat email tidak valid.');
}

if (strlen($password) < 8) {
    jsonResponse('error', 'Kata sandi minimal harus 8 karakter.');
}

if ($password !== $confirmPassword) {
    jsonResponse('error', 'Konfirmasi kata sandi tidak cocok.');
}

$userModel = new User();

// Check if email registered
if ($userModel->emailExists($email)) {
    jsonResponse('error', 'Alamat email sudah terdaftar. Silakan gunakan email lain atau login.');
}

try {
    // 1. Create User
    $userId = $userModel->create($fullname, $email, $password);

    // 2. Generate OTP & Hash
    $otpManager = new OTP();
    $otpData = $otpManager->createOTP($userId);

    // 3. Send Email
    $mailer = new Mailer();
    $mailer->sendOTP($email, $fullname, $otpData['plain_otp'], $otpData['minutes']);

    // 4. Set Pending Session for OTP Verification Page
    $auth = new Auth();
    $auth->setPendingVerification($userId, $email, $otpData['plain_otp']);

    // Return response with dev info if email wasn't configured
    $debugData = [];
    if (env('APP_ENV') === 'development') {
        $debugData['dev_otp'] = $otpData['plain_otp']; // Helpful for quick testing in dev
    }

    jsonResponse('success', 'Registrasi berhasil! Kode OTP 6 digit telah dikirimkan ke email Anda.', [
        'redirect' => baseUrl('auth/verify.php'),
        'email'    => $email,
        'dev_info' => $debugData
    ]);

} catch (Exception $e) {
    error_log("Register API Error: " . $e->getMessage());
    jsonResponse('error', 'Terjadi kesalahan pada server saat memproses registrasi.', [], 500);
}
