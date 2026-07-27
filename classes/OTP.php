<?php
/**
 * OTP Manager Class
 * Sigma OTP System
 */

require_once __DIR__ . '/Database.php';

class OTP {
    private PDO $db;
    private int $expirationMinutes;
    private int $maxResendAttempts;
    private int $resendWindowMinutes;
    private int $maxVerifyAttempts;

    public function __construct() {
        $this->db = Database::getInstance();
        $this->expirationMinutes = (int)env('OTP_EXPIRATION_MINUTES', 5);
        $this->maxResendAttempts  = (int)env('OTP_MAX_RESEND_ATTEMPTS', 3);
        $this->resendWindowMinutes= (int)env('OTP_RESEND_TIMEFRAME_MINUTES', 15);
        $this->maxVerifyAttempts  = (int)env('OTP_MAX_VERIFY_ATTEMPTS', 5);
    }

    /**
     * Generate 6-Digit Plain OTP Code
     */
    public function generateCode(): string {
        return sprintf("%06d", random_int(0, 999999));
    }

    /**
     * Check if user exceeded resend limit in timeframe (3 times in 15 minutes)
     */
    public function checkResendLimit(int $userId): bool {
        $timeframeStart = date('Y-m-d H:i:s', strtotime("-{$this->resendWindowMinutes} minutes"));
        
        $stmt = $this->db->prepare("
            SELECT COUNT(*) as total 
            FROM otp_codes 
            WHERE user_id = :user_id AND created_at >= :timeframe
        ");
        $stmt->execute([
            ':user_id'   => $userId,
            ':timeframe' => $timeframeStart
        ]);
        $row = $stmt->fetch();
        return ($row['total'] ?? 0) >= $this->maxResendAttempts;
    }

    /**
     * Generate & Store Hashed OTP for User
     * Returns plain OTP string to send via Mailer
     */
    public function createOTP(int $userId): array {
        // Invalidate all previous active unused OTPs for this user
        $stmtInvalidate = $this->db->prepare("
            UPDATE otp_codes 
            SET is_used = 1 
            WHERE user_id = :user_id AND is_used = 0
        ");
        $stmtInvalidate->execute([':user_id' => $userId]);

        // Generate 6 digit OTP
        $plainOtp = $this->generateCode();
        $otpHash = password_hash($plainOtp, PASSWORD_BCRYPT);
        $now = date('Y-m-d H:i:s');
        $expiredAt = date('Y-m-d H:i:s', strtotime("+{$this->expirationMinutes} minutes"));

        $stmt = $this->db->prepare("
            INSERT INTO otp_codes (user_id, otp_hash, expired_at, attempts, is_used, created_at)
            VALUES (:user_id, :otp_hash, :expired_at, 0, 0, :created_at)
        ");
        $stmt->execute([
            ':user_id'    => $userId,
            ':otp_hash'   => $otpHash,
            ':expired_at' => $expiredAt,
            ':created_at' => $now
        ]);

        return [
            'plain_otp'  => $plainOtp,
            'expired_at' => $expiredAt,
            'minutes'    => $this->expirationMinutes
        ];
    }

    /**
     * Get active OTP row for user
     */
    public function getActiveOTP(int $userId): ?array {
        $now = date('Y-m-d H:i:s');
        $stmt = $this->db->prepare("
            SELECT * FROM otp_codes 
            WHERE user_id = :user_id AND is_used = 0 AND expired_at > :now_time 
            ORDER BY id DESC 
            LIMIT 1
        ");
        $stmt->execute([
            ':user_id'  => $userId,
            ':now_time' => $now
        ]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Verify Submitted OTP
     */
    public function verifyOTP(int $userId, string $submittedOtp): array {
        $otpRow = $this->getActiveOTP($userId);

        if (!$otpRow) {
            return [
                'success' => false,
                'message' => 'Kode OTP tidak ditemukan atau telah kadaluarsa. Silakan minta kode baru.'
            ];
        }

        // Check if max attempts reached
        if ($otpRow['attempts'] >= $this->maxVerifyAttempts) {
            // Mark as used/invalidated
            $this->markAsUsed($otpRow['id']);
            return [
                'success' => false,
                'message' => 'Anda telah melebihi batas percobaan. Silakan kirim ulang kode OTP.'
            ];
        }

        // Increment attempts count
        $stmtInc = $this->db->prepare("UPDATE otp_codes SET attempts = attempts + 1 WHERE id = :id");
        $stmtInc->execute([':id' => $otpRow['id']]);

        // Verify hash
        if (password_verify(trim($submittedOtp), $otpRow['otp_hash'])) {
            // Mark as used
            $this->markAsUsed($otpRow['id']);
            return [
                'success' => true,
                'message' => 'Verifikasi OTP berhasil!'
            ];
        }

        $remainingAttempts = $this->maxVerifyAttempts - ($otpRow['attempts'] + 1);
        return [
            'success' => false,
            'message' => "Kode OTP salah. Sisa percobaan: {$remainingAttempts} kali."
        ];
    }

    /**
     * Mark OTP as Used
     */
    public function markAsUsed(int $otpId): bool {
        $stmt = $this->db->prepare("UPDATE otp_codes SET is_used = 1 WHERE id = :id");
        return $stmt->execute([':id' => $otpId]);
    }

    /**
     * Get OTP Statistics for user
     */
    public function getOTPStats(int $userId): array {
        // Total OTPs requested all time
        $stmtTotal = $this->db->prepare("SELECT COUNT(*) as total FROM otp_codes WHERE user_id = :user_id");
        $stmtTotal->execute([':user_id' => $userId]);
        $totalAll = (int)($stmtTotal->fetch()['total'] ?? 0);

        // Total OTPs requested in last 24 hours
        $time24h = date('Y-m-d H:i:s', strtotime('-24 hours'));
        $stmt24h = $this->db->prepare("SELECT COUNT(*) as total FROM otp_codes WHERE user_id = :user_id AND created_at >= :t24h");
        $stmt24h->execute([':user_id' => $userId, ':t24h' => $time24h]);
        $total24h = (int)($stmt24h->fetch()['total'] ?? 0);

        // OTPs in rate limit window (last 15 mins)
        $time15m = date('Y-m-d H:i:s', strtotime("-{$this->resendWindowMinutes} minutes"));
        $stmt15m = $this->db->prepare("SELECT COUNT(*) as total FROM otp_codes WHERE user_id = :user_id AND created_at >= :t15m");
        $stmt15m->execute([':user_id' => $userId, ':t15m' => $time15m]);
        $inWindow = (int)($stmt15m->fetch()['total'] ?? 0);

        $remainingResend = max(0, $this->maxResendAttempts - $inWindow);

        // Get latest OTP code row
        $stmtLatest = $this->db->prepare("
            SELECT created_at, expired_at, attempts, is_used 
            FROM otp_codes 
            WHERE user_id = :user_id 
            ORDER BY id DESC 
            LIMIT 1
        ");
        $stmtLatest->execute([':user_id' => $userId]);
        $latest = $stmtLatest->fetch() ?: null;

        return [
            'total_all'        => $totalAll,
            'total_24h'        => $total24h,
            'in_window'        => $inWindow,
            'max_window'       => $this->maxResendAttempts,
            'remaining_resend' => $remainingResend,
            'latest'           => $latest
        ];
    }
}
