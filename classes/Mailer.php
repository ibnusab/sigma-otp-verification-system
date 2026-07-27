<?php
/**
 * Email Delivery Class (PHPMailer Integration)
 * Sigma OTP System
 */

require_once __DIR__ . '/../config/config.php';

// Check composer autoloader for PHPMailer
if (file_exists(__DIR__ . '/../vendor/autoload.php')) {
    require_once __DIR__ . '/../vendor/autoload.php';
}

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

class Mailer {
    private array $config;

    public function __construct() {
        $this->config = require __DIR__ . '/../config/mail.php';
    }

    /**
     * Send OTP Email with Responsive Glassmorphic Card Design
     */
    public function sendOTP(string $toEmail, string $recipientName, string $otpCode, int $expirationMinutes = 5): bool {
        $subject = "Kode OTP Verifikasi - Sigma Security";
        
        $body = "
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset='UTF-8'>
            <style>
                body { font-family: 'Segoe UI', Arial, sans-serif; background-color: #0f172a; margin: 0; padding: 20px; color: #f8fafc; }
                .container { max-width: 520px; margin: 0 auto; background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%); border-radius: 16px; border: 1px solid rgba(255,255,255,0.1); padding: 36px; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.5); }
                .brand { font-size: 22px; font-weight: 800; color: #38bdf8; text-align: center; margin-bottom: 24px; letter-spacing: 1px; }
                .greeting { font-size: 16px; color: #e2e8f0; margin-bottom: 12px; }
                .text { font-size: 14px; color: #94a3b8; line-height: 1.6; margin-bottom: 24px; }
                .otp-card { background: rgba(56, 189, 248, 0.08); border: 1px dashed #38bdf8; border-radius: 12px; padding: 20px; text-align: center; margin-bottom: 24px; }
                .otp-code { font-size: 38px; font-weight: 800; color: #38bdf8; letter-spacing: 8px; font-family: monospace; }
                .expire { font-size: 13px; color: #f43f5e; margin-top: 8px; font-weight: 600; }
                .footer { text-align: center; font-size: 12px; color: #64748b; margin-top: 28px; border-top: 1px solid rgba(255,255,255,0.05); padding-top: 16px; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='brand'>🔒 SIGMA OTP SECURITY</div>
                <div class='greeting'>Halo, <strong>" . htmlspecialchars($recipientName) . "</strong></div>
                <div class='text'>Gunakan kode OTP berikut untuk memverifikasi akun Anda. Jangan berikan kode ini kepada siapapun demi keamanan akun Anda.</div>
                
                <div class='otp-card'>
                    <div class='otp-code'>" . htmlspecialchars($otpCode) . "</div>
                    <div class='expire'>⏱️ Berlaku selama " . $expirationMinutes . " menit</div>
                </div>

                <div class='text'>Jika Anda tidak merasa melakukan permintaan verifikasi ini, abaikan pesan email ini.</div>
                <div class='footer'>&copy; " . date('Y') . " Sigma OTP Verification System. Production Ready Security.</div>
            </div>
        </body>
        </html>
        ";

        return $this->sendMail($toEmail, $recipientName, $subject, $body);
    }

    /**
     * Send Password Reset Link Email
     */
    public function sendPasswordReset(string $toEmail, string $recipientName, string $resetLink, int $expirationMinutes = 15): bool {
        $subject = "Reset Password Akun - Sigma Security";
        
        $body = "
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset='UTF-8'>
            <style>
                body { font-family: 'Segoe UI', Arial, sans-serif; background-color: #0f172a; margin: 0; padding: 20px; color: #f8fafc; }
                .container { max-width: 520px; margin: 0 auto; background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%); border-radius: 16px; border: 1px solid rgba(255,255,255,0.1); padding: 36px; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.5); }
                .brand { font-size: 22px; font-weight: 800; color: #38bdf8; text-align: center; margin-bottom: 24px; letter-spacing: 1px; }
                .btn { display: inline-block; background: linear-gradient(135deg, #0284c7 0%, #2563eb 100%); color: #ffffff !important; padding: 14px 28px; font-weight: 700; text-decoration: none; border-radius: 10px; margin: 16px 0; box-shadow: 0 4px 14px rgba(37, 99, 235, 0.4); }
                .footer { text-align: center; font-size: 12px; color: #64748b; margin-top: 28px; border-top: 1px solid rgba(255,255,255,0.05); padding-top: 16px; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='brand'>🔒 SIGMA OTP SECURITY</div>
                <p>Halo, <strong>" . htmlspecialchars($recipientName) . "</strong></p>
                <p>Kami menerima permintaan untuk mereset kata sandi akun Anda. Klik tombol di bawah ini untuk mereset kata sandi:</p>
                <p style='text-align: center;'>
                    <a href='" . htmlspecialchars($resetLink) . "' class='btn'>Reset Kata Sandi</a>
                </p>
                <p style='font-size:12px; color:#94a3b8;'>Tautan ini berlaku selama " . $expirationMinutes . " menit. Jika tombol tidak bekerja, salin tautan berikut ke browser Anda:<br><a href='" . htmlspecialchars($resetLink) . "' style='color:#38bdf8;'>" . htmlspecialchars($resetLink) . "</a></p>
                <div class='footer'>&copy; " . date('Y') . " Sigma OTP System.</div>
            </div>
        </body>
        </html>
        ";

        return $this->sendMail($toEmail, $recipientName, $subject, $body);
    }

    /**
     * Dispatch Mail using PHPMailer with Fallback
     */
    private function sendMail(string $toEmail, string $recipientName, string $subject, string $bodyHtml): bool {
        $username = trim($this->config['username'] ?? '');
        $password = trim($this->config['password'] ?? '');
        $host     = trim($this->config['host'] ?? '');

        // If SMTP credentials are empty or placeholder, directly use local log mailer
        if (empty($username) || empty($password) || strpos($username, 'your-') !== false || strpos($username, 'example.com') !== false || empty($host)) {
            return $this->fallbackLogMail($toEmail, $subject, $bodyHtml);
        }

        if (class_exists('PHPMailer\PHPMailer\PHPMailer')) {
            try {
                $mail = new PHPMailer(true);

                // Server settings
                $mail->isSMTP();
                $mail->Host       = $host;
                $mail->SMTPAuth   = true;
                $mail->Username   = $username;
                $mail->Password   = $password;
                $mail->SMTPSecure = $this->config['encryption'] === 'ssl' ? PHPMailer::ENCRYPTION_SMTPS : PHPMailer::ENCRYPTION_STARTTLS;
                $mail->Port       = $this->config['port'];
                $mail->CharSet    = 'UTF-8';
                $mail->Timeout    = 3; // 3 seconds timeout

                // Recipients
                $mail->setFrom($this->config['from']['address'], $this->config['from']['name']);
                $mail->addAddress($toEmail, $recipientName);

                // Content
                $mail->isHTML(true);
                $mail->Subject = $subject;
                $mail->Body    = $bodyHtml;
                $mail->AltBody = strip_tags($bodyHtml);

                $mail->send();
                return true;
            } catch (\Throwable $e) {
                error_log("PHPMailer exception: " . $e->getMessage());
                return $this->fallbackLogMail($toEmail, $subject, $bodyHtml);
            }
        } else {
            return $this->fallbackLogMail($toEmail, $subject, $bodyHtml);
        }
    }

    /**
     * Fallback for Dev Environments without SMTP configured
     */
    private function fallbackLogMail(string $toEmail, string $subject, string $bodyHtml): bool {
        $logDir = __DIR__ . '/../storage/mail_logs';
        if (!is_dir($logDir)) {
            @mkdir($logDir, 0777, true);
        }
        $filename = $logDir . '/mail_' . date('Ymd_His') . '_' . md5($toEmail) . '.html';
        file_put_contents($filename, $bodyHtml);
        return true;
    }
}
