<?php
/**
 * API Forgot & Reset Password Endpoint
 * Sigma OTP System
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../classes/User.php';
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

$action = $inputData['action'] ?? 'request';
$userModel = new User();

if ($action === 'request') {
    $email = sanitize($inputData['email'] ?? '');

    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        jsonResponse('error', 'Silakan masukkan alamat email yang valid.');
    }

    $user = $userModel->findByEmail($email);

    if (!$user) {
        // Security best practice: Don't explicitly reveal if email exists, but confirm request sent
        jsonResponse('success', 'Jika email terdaftar, instruksi reset kata sandi telah dikirimkan ke email Anda.');
    }

    $token = bin2hex(random_bytes(32));
    $userModel->createPasswordResetToken($user['id'], $token, 15);

    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? "https" : "http";
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost:3000';
    $resetLink = $scheme . '://' . $host . baseUrl('auth/forgot-password.php?token=' . $token);

    $mailer = new Mailer();
    $mailer->sendPasswordReset($user['email'], $user['fullname'], $resetLink, 15);

    $debugData = [];
    if (env('APP_ENV') === 'development') {
        $debugData['reset_link'] = $resetLink;
    }

    jsonResponse('success', 'Instruksi reset kata sandi telah dikirimkan ke email Anda.', [
        'dev_info' => $debugData
    ]);

} elseif ($action === 'reset') {
    $token           = trim($inputData['token'] ?? '');
    $newPassword     = $inputData['new_password'] ?? '';
    $confirmPassword = $inputData['confirm_password'] ?? '';

    if (empty($token)) {
        jsonResponse('error', 'Token reset tidak ditemukan.');
    }

    if (strlen($newPassword) < 8) {
        jsonResponse('error', 'Kata sandi baru minimal harus 8 karakter.');
    }

    if ($newPassword !== $confirmPassword) {
        jsonResponse('error', 'Konfirmasi kata sandi tidak cocok.');
    }

    $resetRow = $userModel->findPasswordResetToken($token);

    if (!$resetRow) {
        jsonResponse('error', 'Token reset kata sandi tidak valid atau telah kadaluarsa.');
    }

    // Update password
    $userModel->updatePassword($resetRow['user_id'], $newPassword);
    $userModel->deletePasswordResetToken($token);

    jsonResponse('success', 'Kata sandi Anda berhasil diperbarui! Silakan login.', [
        'redirect' => baseUrl('auth/login.php')
    ]);
} else {
    jsonResponse('error', 'Aksi tidak dikenal.');
}
