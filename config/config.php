<?php
/**
 * Global Application Configuration & Helper Functions
 * Sigma OTP System
 */

// Environment parser
if (!function_exists('loadEnv')) {
    function loadEnv($filePath) {
        if (!file_exists($filePath)) {
            return;
        }
        $lines = file($filePath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        foreach ($lines as $line) {
            $line = trim($line);
            if (empty($line) || strpos($line, '#') === 0) {
                continue;
            }
            if (strpos($line, '=') !== false) {
                list($name, $value) = explode('=', $line, 2);
                $name = trim($name);
                $value = trim($value, " \t\n\r\0\x0B\"'");
                if (!array_key_exists($name, $_SERVER) && !array_key_exists($name, $_ENV)) {
                    putenv("{$name}={$value}");
                    $_ENV[$name] = $value;
                    $_SERVER[$name] = $value;
                }
            }
        }
    }
}

// Load .env
loadEnv(__DIR__ . '/../.env');

// Helper function to get env variable
if (!function_exists('env')) {
    function env($key, $default = null) {
        $value = getenv($key);
        if ($value === false) {
            return $default;
        }
        switch (strtolower($value)) {
            case 'true':
            case '(true)':
                return true;
            case 'false':
            case '(false)':
                return false;
            case 'empty':
            case '(empty)':
                return '';
            case 'null':
            case '(null)':
                return null;
        }
        return $value;
    }
}

// Set default timezone
date_default_timezone_set(env('APP_TIMEZONE', 'Asia/Jakarta'));

// Start Secure Session
if (session_status() === PHP_SESSION_NONE) {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower($_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https')
        || (!empty($_SERVER['HTTP_X_FORWARDED_SSL']) && strtolower($_SERVER['HTTP_X_FORWARDED_SSL']) === 'on')
        || (isset($_SERVER['HTTP_HOST']) && str_contains($_SERVER['HTTP_HOST'], 'run.app'));

    session_set_cookie_params([
        'lifetime' => 86400,
        'path' => '/',
        'domain' => '',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => $isHttps ? 'None' : 'Lax'
    ]);

    session_start();

    // Attach Partitioned attribute to cookies for modern browser iframe compatibility (CHIPS) when HTTPS
    if ($isHttps) {
        header_register_callback(function() {
            $headers = headers_list();
            $cookiesToUpdate = [];
            foreach ($headers as $header) {
                if (stripos($header, 'Set-Cookie:') === 0) {
                    if (stripos($header, 'Partitioned') === false) {
                        $cookiesToUpdate[] = $header . '; Partitioned';
                    } else {
                        $cookiesToUpdate[] = $header;
                    }
                }
            }
            if (!empty($cookiesToUpdate)) {
                header_remove('Set-Cookie');
                foreach ($cookiesToUpdate as $cookieHeader) {
                    header($cookieHeader, false);
                }
            }
        });
    }
}

// CSRF Token Generator
if (!function_exists('generateCsrfToken')) {
    function generateCsrfToken() {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }
}

// CSRF Token Verifier
if (!function_exists('verifyCsrfToken')) {
    function verifyCsrfToken($token) {
        if (empty($token)) {
            return false;
        }
        if (empty($_SESSION['csrf_token'])) {
            if (is_string($token) && strlen($token) === 64 && ctype_xdigit($token)) {
                $_SESSION['csrf_token'] = $token;
                return true;
            }
            return false;
        }
        return hash_equals($_SESSION['csrf_token'], (string)$token);
    }
}

// JSON Response Helper
if (!function_exists('jsonResponse')) {
    function jsonResponse($status, $message, $data = [], $httpCode = 200) {
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        http_response_code(200);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'status' => $status,
            'message' => $message,
            'data' => $data,
            'timestamp' => time()
        ]);
        exit;
    }
}

// Input Sanitizer
if (!function_exists('sanitize')) {
    function sanitize($data) {
        return htmlspecialchars(trim((string)$data), ENT_QUOTES, 'UTF-8');
    }
}

// Base URL helper
if (!function_exists('baseUrl')) {
    function baseUrl($path = '') {
        $cleanPath = '/' . ltrim($path, '/');
        return ($path === '' || $path === '/') ? '/' : $cleanPath;
    }
}
