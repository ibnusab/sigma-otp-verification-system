<?php
/**
 * User Model Class
 * Sigma OTP System
 */

require_once __DIR__ . '/Database.php';

class User {
    private PDO $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    /**
     * Find user by Email
     */
    public function findByEmail(string $email): ?array {
        $stmt = $this->db->prepare("SELECT * FROM users WHERE email = :email LIMIT 1");
        $stmt->execute([':email' => strtolower(trim($email))]);
        $user = $stmt->fetch();
        return $user ?: null;
    }

    /**
     * Find user by ID
     */
    public function findById(int $id): ?array {
        $stmt = $this->db->prepare("SELECT * FROM users WHERE id = :id LIMIT 1");
        $stmt->execute([':id' => $id]);
        $user = $stmt->fetch();
        return $user ?: null;
    }

    /**
     * Check if email already exists
     */
    public function emailExists(string $email): bool {
        return $this->findByEmail($email) !== null;
    }

    /**
     * Create new user
     */
    public function create(string $fullname, string $email, string $password): int {
        $hashedPassword = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
        $now = date('Y-m-d H:i:s');
        
        $stmt = $this->db->prepare("
            INSERT INTO users (fullname, email, password, is_verified, status, created_at, updated_at)
            VALUES (:fullname, :email, :password, 0, 'active', :created_at, :updated_at)
        ");

        $stmt->execute([
            ':fullname'   => trim($fullname),
            ':email'      => strtolower(trim($email)),
            ':password'   => $hashedPassword,
            ':created_at' => $now,
            ':updated_at' => $now
        ]);

        return (int)$this->db->lastInsertId();
    }

    /**
     * Verify user password
     */
    public function verifyPassword(string $password, string $hashedPassword): bool {
        return password_verify($password, $hashedPassword);
    }

    /**
     * Set user as verified
     */
    public function setVerified(int $userId): bool {
        $now = date('Y-m-d H:i:s');
        $stmt = $this->db->prepare("UPDATE users SET is_verified = 1, updated_at = :updated_at WHERE id = :id");
        return $stmt->execute([':updated_at' => $now, ':id' => $userId]);
    }

    /**
     * Update user password
     */
    public function updatePassword(int $userId, string $newPassword): bool {
        $hashedPassword = password_hash($newPassword, PASSWORD_BCRYPT, ['cost' => 12]);
        $now = date('Y-m-d H:i:s');
        $stmt = $this->db->prepare("UPDATE users SET password = :password, updated_at = :updated_at WHERE id = :id");
        return $stmt->execute([
            ':password'   => $hashedPassword,
            ':updated_at' => $now,
            ':id'         => $userId
        ]);
    }

    /**
     * Log user login attempt
     */
    public function logLogin(?int $userId, string $ipAddress, string $browser, string $status): bool {
        $now = date('Y-m-d H:i:s');
        $stmt = $this->db->prepare("
            INSERT INTO login_logs (user_id, ip_address, browser, login_time, status)
            VALUES (:user_id, :ip_address, :browser, :login_time, :status)
        ");
        return $stmt->execute([
            ':user_id'    => $userId,
            ':ip_address' => $ipAddress,
            ':browser'    => $browser,
            ':login_time' => $now,
            ':status'     => $status
        ]);
    }

    /**
     * Get last successful login info
     */
    public function getLastLoginInfo(int $userId): ?array {
        $stmt = $this->db->prepare("
            SELECT ip_address, browser, login_time 
            FROM login_logs 
            WHERE user_id = :user_id AND status = 'success' 
            ORDER BY id DESC 
            LIMIT 1
        ");
        $stmt->execute([':user_id' => $userId]);
        $log = $stmt->fetch();
        return $log ?: null;
    }

    /**
     * Store Password Reset Token
     */
    public function createPasswordResetToken(int $userId, string $token, int $expirationMinutes = 15): bool {
        // Invalidate old tokens for this user
        $stmtDel = $this->db->prepare("DELETE FROM password_resets WHERE user_id = :user_id");
        $stmtDel->execute([':user_id' => $userId]);

        $now = date('Y-m-d H:i:s');
        $expiredAt = date('Y-m-d H:i:s', strtotime("+{$expirationMinutes} minutes"));
        $stmt = $this->db->prepare("
            INSERT INTO password_resets (user_id, token, expired_at, created_at)
            VALUES (:user_id, :token, :expired_at, :created_at)
        ");
        return $stmt->execute([
            ':user_id'    => $userId,
            ':token'      => $token,
            ':expired_at' => $expiredAt,
            ':created_at' => $now
        ]);
    }

    /**
     * Verify Password Reset Token
     */
    public function findPasswordResetToken(string $token): ?array {
        $now = date('Y-m-d H:i:s');
        $stmt = $this->db->prepare("
            SELECT * FROM password_resets 
            WHERE token = :token AND expired_at > :now_time 
            LIMIT 1
        ");
        $stmt->execute([
            ':token'    => $token,
            ':now_time' => $now
        ]);
        $data = $stmt->fetch();
        return $data ?: null;
    }

    /**
     * Delete Reset Token
     */
    public function deletePasswordResetToken(string $token): bool {
        $stmt = $this->db->prepare("DELETE FROM password_resets WHERE token = :token");
        return $stmt->execute([':token' => $token]);
    }

    /**
     * Get recent login logs for user
     */
    public function getLoginLogs(int $userId, int $limit = 10): array {
        $stmt = $this->db->prepare("
            SELECT ip_address, browser, login_time, status 
            FROM login_logs 
            WHERE user_id = :user_id 
            ORDER BY id DESC 
            LIMIT :limit
        ");
        $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll() ?: [];
    }

    /**
     * Get login statistics for user
     */
    public function getLoginStats(int $userId): array {
        $stmtTotal = $this->db->prepare("SELECT COUNT(*) as total FROM login_logs WHERE user_id = :user_id AND status = 'success'");
        $stmtTotal->execute([':user_id' => $userId]);
        $totalSuccess = (int)($stmtTotal->fetch()['total'] ?? 0);

        $stmtFailed = $this->db->prepare("SELECT COUNT(*) as total FROM login_logs WHERE user_id = :user_id AND status = 'failed'");
        $stmtFailed->execute([':user_id' => $userId]);
        $totalFailed = (int)($stmtFailed->fetch()['total'] ?? 0);

        return [
            'total_success'  => $totalSuccess,
            'total_failed'   => $totalFailed,
            'total_attempts' => $totalSuccess + $totalFailed
        ];
    }
}
