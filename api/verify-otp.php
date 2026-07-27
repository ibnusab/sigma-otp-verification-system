<?php
/**
 * API Verify OTP Endpoint
 * Sigma OTP System
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../classes/User.php';
require_once __DIR__ . '/../classes/OTP.php';
require_once __DIR__ . '/../classes/Auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse('error', 'Metode request tidak diizinkan.', [], 405);
}

$inputData = json_decode(file_get_contents('php://input'), true) ?? $_POST;

$csrfToken = $inputData['csrf_token'] ?? '';
if (!verifyCsrfToken($csrfToken)) {
    jsonResponse('error', 'Token CSRF tidak valid.', [], 403);
}

$otpCode = trim($inputData['otp_code'] ?? '');

if (empty($otpCode) || !preg_match('/^[0-9]{6}$/', $otpCode)) {
    jsonResponse('error', 'Silakan masukkan 6 digit angka kode OTP.');
}

$auth = new Auth();
$pending = $auth->getPendingVerification();
$userId = null;
$emailInput = trim($inputData['email'] ?? '');

if ($pending) {
    $userId = $pending['user_id'];
} elseif (!empty($_SESSION['user_id'])) {
    $userId = $_SESSION['user_id'];
} elseif (!empty($emailInput)) {
    $tempUserModel = new User();
    $foundUser = $tempUserModel->findByEmail($emailInput);
    if ($foundUser) {
        $userId = $foundUser['id'];
        $auth->setPendingVerification($foundUser['id'], $foundUser['email']);
    }
}

if (!$userId) {
    jsonResponse('error', 'Sesi verifikasi tidak ditemukan. Silakan masukan email Anda kembali.', [
        'redirect' => baseUrl('auth/verify.php')
    ], 400);
}

$userModel = new User();
$user = $userModel->findById($userId);

if (!$user) {
    jsonResponse('error', 'Pengguna tidak ditemukan.');
}

$otpManager = new OTP();
$result = $otpManager->verifyOTP($userId, $otpCode);

if (!$result['success']) {
    jsonResponse('error', $result['message']);
}

// Mark user as verified in database
$userModel->setVerified($userId);
$user['is_verified'] = 1;

// Log in user
$auth->loginUser($user);
$auth->clearPendingVerification();

// Log successful OTP login
$ipAddress = Auth::getClientIp();
$userAgent = Auth::getUserAgent();
$userModel->logLogin($userId, $ipAddress, $userAgent, 'success');

jsonResponse('success', 'Verifikasi OTP berhasil! Akun Anda kini aktif.', [
    'redirect' => baseUrl('dashboard.php')
]);
