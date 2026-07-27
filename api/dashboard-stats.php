<?php
/**
 * Dashboard Real-Time API Endpoint
 * Sigma OTP System
 */

header('Content-Type: application/json');

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../classes/Auth.php';
require_once __DIR__ . '/../classes/User.php';
require_once __DIR__ . '/../classes/OTP.php';
require_once __DIR__ . '/../classes/Database.php';

$auth = new Auth();
if (!$auth->check()) {
    http_response_code(401);
    echo json_encode([
        'status'  => 'error',
        'message' => 'Unauthenticated session'
    ]);
    exit;
}

$currentUser = $auth->user();
$userId = (int)$currentUser['id'];

$userModel = new User();
$otpManager = new OTP();

// Fetch fresh user data from DB
$freshUser = $userModel->findById($userId);
if (!$freshUser) {
    http_response_code(404);
    echo json_encode(['status' => 'error', 'message' => 'User not found']);
    exit;
}

$loginStats = $userModel->getLoginStats($userId);
$otpStats = $otpManager->getOTPStats($userId);
$loginLogs = $userModel->getLoginLogs($userId, 10);

// Calculate Security Score
$score = 50; // Base score
if ($freshUser['is_verified']) $score += 30; // Email OTP verified
if (!empty($freshUser['password'])) $score += 15; // Password bcrypt hashed
if ($loginStats['total_failed'] === 0) $score += 5; // Clean login log

$memoryBytes = memory_get_usage(true);
$memoryFormatted = round($memoryBytes / 1024 / 1024, 2) . ' MB';

jsonResponse('success', 'Real-time dashboard metrics fetched', [
    'user' => [
        'id'          => (int)$freshUser['id'],
        'fullname'    => $freshUser['fullname'],
        'email'       => $freshUser['email'],
        'is_verified' => (int)$freshUser['is_verified'],
        'status'      => $freshUser['status'],
        'created_at'  => $freshUser['created_at'],
        'updated_at'  => $freshUser['updated_at']
    ],
    'login_stats' => $loginStats,
    'otp_stats'   => $otpStats,
    'logs'        => array_map(function($log) {
        return [
            'login_time' => $log['login_time'],
            'ip_address' => $log['ip_address'],
            'browser'    => $log['browser'],
            'status'     => $log['status']
        ];
    }, $loginLogs),
    'system' => [
        'db_driver'     => strtoupper(Database::getDriver()),
        'php_version'   => 'PHP ' . PHP_VERSION,
        'security_score'=> $score . '%',
        'memory_usage'  => $memoryFormatted,
        'server_time'   => date('Y-m-d H:i:s'),
        'server_time_formatted' => date('d M Y - H:i:s') . ' WIB'
    ]
]);
