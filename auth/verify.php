<?php
/**
 * OTP Verification Page
 * Sigma OTP System
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../classes/Auth.php';
require_once __DIR__ . '/../classes/OTP.php';
require_once __DIR__ . '/../classes/User.php';
require_once __DIR__ . '/../classes/Mailer.php';

$auth = new Auth();
$pending = $auth->getPendingVerification();
$userEmail = '';
$userId = null;

if ($pending) {
    $userId = $pending['user_id'];
    $userEmail = $pending['email'];
} elseif (!empty($_SESSION['user_id'])) {
    $userId = $_SESSION['user_id'];
    $userEmail = $_SESSION['user_email'] ?? 'Akun Anda';
} elseif (!empty($_REQUEST['email'])) {
    $userModel = new User();
    $u = $userModel->findByEmail(sanitize($_REQUEST['email']));
    if ($u) {
        $otpManager = new OTP();
        $otpData = $otpManager->createOTP($u['id']);
        $mailer = new Mailer();
        $mailer->sendOTP($u['email'], $u['fullname'], $otpData['plain_otp'], $otpData['minutes']);
        $auth->setPendingVerification($u['id'], $u['email'], $otpData['plain_otp']);
        $userId = $u['id'];
        $userEmail = $u['email'];
    }
}

$pageTitle = 'Verifikasi Kode OTP - Sigma OTP System';
include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/navbar.php';
?>

<main class="container my-auto py-5">
    <div class="row justify-content-center">
        <div class="col-12 col-md-8 col-lg-5">
            <div class="card glass-card border-0 shadow-2xl rounded-4 overflow-hidden">
                <div class="card-body p-4 p-sm-5">
                    
                    <?php if (!$userId): ?>
                        <!-- Form to Enter Email if No Session Found -->
                        <div class="text-center mb-4">
                            <div class="p-3 bg-amber-50 text-amber-600 rounded-2xl d-inline-flex mb-3">
                                <i class="bi bi-shield-lock-fill fs-3"></i>
                            </div>
                            <h3 class="fw-bold text-slate-900 mb-1">Verifikasi Kode OTP</h3>
                            <p class="text-slate-500 small">Masukkan email terdaftar Anda untuk menerima atau memasukkan kode verifikasi 6 digit.</p>
                        </div>

                        <form action="<?= baseUrl('auth/verify.php') ?>" method="GET" class="needs-validation">
                            <div class="mb-3">
                                <label for="email" class="form-label text-slate-700 small fw-semibold">Alamat Email Terdaftar</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-slate-50 border-slate-300 text-slate-500">
                                        <i class="bi bi-envelope"></i>
                                    </span>
                                    <input type="email" class="form-control border-slate-300 text-slate-900" id="email" name="email" placeholder="nama@domain.com" required>
                                </div>
                            </div>
                            <button type="submit" class="btn btn-primary-accent w-100 py-3 rounded-xl fw-bold text-white shadow-sm">
                                Lanjutkan Verifikasi <i class="bi bi-arrow-right ms-1"></i>
                            </button>
                        </form>
                        <div class="text-center mt-4 pt-3 border-top border-slate-100">
                            <a href="<?= baseUrl('auth/login.php') ?>" class="text-slate-500 small text-decoration-none">
                                <i class="bi bi-arrow-left"></i> Kembali ke Halaman Masuk
                            </a>
                        </div>
                    <?php else: ?>
                        <!-- Header Title -->
                        <div class="text-center mb-4">
                            <div class="p-3 bg-blue-50 text-blue-600 rounded-2xl d-inline-flex mb-3">
                                <i class="bi bi-envelope-check-fill fs-3"></i>
                            </div>
                            <h3 class="fw-bold text-slate-900 mb-1">Verifikasi Kode OTP</h3>
                            <p class="text-slate-500 small mb-2">Masukkan 6 digit kode unik yang telah kami kirimkan ke:</p>
                            <span class="badge bg-blue-50 text-blue-700 border border-blue-200 px-3 py-1.5 rounded-full font-mono text-sm fw-semibold">
                                <?= htmlspecialchars($userEmail) ?>
                            </span>
                        </div>

                        <?php if (!empty($_SESSION['pending_otp_dev_code'])): ?>
                        <!-- Demo Mode OTP Helper Banner -->
                        <div class="alert alert-info border-blue-200 bg-blue-50/90 rounded-2xl p-3 mb-4 d-flex align-items-center justify-content-between gap-2 shadow-sm">
                            <div class="d-flex align-items-center gap-2">
                                <i class="bi bi-shield-check-fill text-blue-600 fs-4"></i>
                                <div>
                                    <div class="text-xs text-slate-500 font-semibold uppercase tracking-wider">Kode OTP Anda (Simulasi Email):</div>
                                    <div class="font-mono fw-extrabold text-blue-800 fs-5 tracking-widest" id="demoOtpDisplay"><?= htmlspecialchars($_SESSION['pending_otp_dev_code']) ?></div>
                                </div>
                            </div>
                            <button type="button" id="btnAutoFillOtp" data-code="<?= htmlspecialchars($_SESSION['pending_otp_dev_code']) ?>" class="btn btn-sm btn-primary-accent rounded-xl px-3 py-2 text-xs font-bold shadow-sm text-nowrap">
                                <i class="bi bi-magic me-1"></i> Isi Otomatis
                            </button>
                        </div>
                        <?php endif; ?>

                        <!-- OTP Form -->
                        <form id="formVerifyOtp" action="<?= baseUrl('api/verify-otp.php') ?>" method="POST">
                            <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
                            <input type="hidden" name="email" value="<?= htmlspecialchars($userEmail) ?>">
                            <input type="hidden" id="otp_code" name="otp_code" value="">

                            <!-- 6 OTP Code Inputs -->
                            <div class="d-flex justify-content-between gap-2 mb-4 otp-inputs-container">
                                <?php for ($i = 0; $i < 6; $i++): ?>
                                    <input type="text" 
                                           class="form-control text-center bg-white border-slate-300 text-slate-900 font-mono fw-bold fs-3 rounded-2xl otp-digit" 
                                           maxlength="1" 
                                           pattern="[0-9]" 
                                           inputmode="numeric" 
                                           data-index="<?= $i ?>"
                                           required>
                                <?php endfor; ?>
                            </div>

                            <!-- Expiration Countdown & Resend Option -->
                            <div class="d-flex flex-column align-items-center mb-4">
                                <div class="d-flex align-items-center gap-2 text-slate-500 small mb-2">
                                    <i class="bi bi-clock-history text-amber-500"></i>
                                    <span>Kode kadaluarsa dalam:</span>
                                    <strong id="otpTimer" class="text-amber-600 font-mono fw-bold">05:00</strong>
                                </div>

                                <button type="button" id="btnResendOtp" class="btn btn-link text-blue-600 text-decoration-none small fw-semibold p-0" data-url="<?= baseUrl('api/resend.php') ?>">
                                    Tidak menerima kode? <span class="underline">Kirim Ulang Kode</span>
                                </button>
                            </div>

                            <!-- Submit Button -->
                            <button type="submit" id="btnVerify" class="btn btn-primary-accent w-100 py-3 rounded-xl fw-bold text-white shadow-sm d-flex align-items-center justify-content-center gap-2">
                                <i class="bi bi-check-circle-fill"></i>
                                <span>Verifikasi OTP</span>
                            </button>
                        </form>

                        <!-- Footer Link -->
                        <div class="text-center mt-4 pt-3 border-top border-slate-100">
                            <p class="text-slate-500 small mb-0">
                                Bukan akun Anda? 
                                <a href="<?= baseUrl('auth/logout.php') ?>" class="text-rose-600 fw-bold text-decoration-none ms-1">Ganti Akun</a>
                            </p>
                        </div>
                    <?php endif; ?>

                </div>
            </div>
        </div>
    </div>
</main>

<?php include __DIR__ . '/../includes/footer.php'; ?>
