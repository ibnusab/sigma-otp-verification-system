<?php
/**
 * Logout Page Handler
 * Sigma OTP System
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../classes/Auth.php';

$auth = new Auth();
$auth->logout();

header('Location: ' . baseUrl('auth/login.php?logout=success'));
exit;
