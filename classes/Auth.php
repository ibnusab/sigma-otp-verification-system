<?php
/**
 * Authentication & Security Manager Class
 * Sigma OTP System
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/User.php';

class Auth {
    private User $userModel;

    public function __construct() {
        $this->userModel = new User();
    }

    /**
     * Set User Session after successful login/verification
     */
    public function loginUser(array $user): void {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $_SESSION['user_id'] = (int)$user['id'];
        $_SESSION['user_fullname'] = $user['fullname'];
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['is_verified'] = (int)$user['is_verified'];
        $_SESSION['login_time'] = time();
    }

    /**
     * Store Pending OTP Verification Session
     */
    public function setPendingVerification(int $userId, string $email, ?string $devOtp = null): void {
        $_SESSION['pending_otp_user_id'] = $userId;
        $_SESSION['pending_otp_email'] = $email;
        $_SESSION['pending_otp_time'] = time();
        if ($devOtp !== null) {
            $_SESSION['pending_otp_dev_code'] = $devOtp;
        }
    }

    /**
     * Get Pending Verification User
     */
    public function getPendingVerification(): ?array {
        if (!empty($_SESSION['pending_otp_user_id']) && !empty($_SESSION['pending_otp_email'])) {
            return [
                'user_id' => $_SESSION['pending_otp_user_id'],
                'email'   => $_SESSION['pending_otp_email']
            ];
        }
        return null;
    }

    /**
     * Clear Pending OTP Session
     */
    public function clearPendingVerification(): void {
        unset($_SESSION['pending_otp_user_id'], $_SESSION['pending_otp_email'], $_SESSION['pending_otp_time']);
    }

    /**
     * Check if user is authenticated and verified
     */
    public function check(): bool {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        return !empty($_SESSION['user_id']) 
            && isset($_SESSION['is_verified']) 
            && (int)$_SESSION['is_verified'] === 1;
    }

    /**
     * Get logged in user details
     */
    public function user(): ?array {
        if ($this->check()) {
            return $this->userModel->findById((int)$_SESSION['user_id']);
        }
        return null;
    }

    /**
     * Middleware: Require Authenticated & Verified User
     */
    public function requireAuth(): void {
        if (!$this->check()) {
            if ($this->isAjax()) {
                jsonResponse('error', 'Sesi telah berakhir, silakan login kembali.', [], 401);
            } else {
                header('Location: ' . baseUrl('auth/login.php?error=unauthorized'));
                exit;
            }
        }
    }

    /**
     * Middleware: Require Guest (not logged in)
     */
    public function requireGuest(): void {
        if ($this->check()) {
            if ($this->isAjax()) {
                jsonResponse('error', 'Anda telah terautentikasi.', [], 400);
            } else {
                header('Location: ' . baseUrl('dashboard.php'));
                exit;
            }
        }
    }

    /**
     * Logout User
     */
    public function logout(): void {
        $_SESSION = array();
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params["path"], $params["domain"],
                $params["secure"], $params["httponly"]
            );
        }
        session_destroy();
    }

    /**
     * Get Client IP Address safely
     */
    public static function getClientIp(): string {
        if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
            $ip = $_SERVER['HTTP_CLIENT_IP'];
        } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $ip = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'])[0];
        } else {
            $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        }
        return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '127.0.0.1';
    }

    /**
     * Get User Agent Browser string
     */
    public static function getUserAgent(): string {
        return sanitize($_SERVER['HTTP_USER_AGENT'] ?? 'Unknown Browser');
    }

    /**
     * Check if Request is AJAX
     */
    public static function isAjax(): bool {
        return (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') 
            || (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false)
            || (isset($_SERVER['CONTENT_TYPE']) && strpos($_SERVER['CONTENT_TYPE'], 'application/json') !== false);
    }
}
