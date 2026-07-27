<?php
/**
 * Forgot & Reset Password Page
 * Sigma OTP System
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../classes/Auth.php';

$auth = new Auth();
$auth->requireGuest();

$token = sanitize($_GET['token'] ?? '');
$isResetMode = !empty($token);

$pageTitle = $isResetMode ? 'Reset Kata Sandi - Sigma OTP System' : 'Lupa Kata Sandi - Sigma OTP System';
include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/navbar.php';
?>

<main class="container my-auto py-5">
    <div class="row justify-content-center">
        <div class="col-12 col-md-8 col-lg-5">
            <div class="card glass-card border-0 shadow-2xl rounded-4 overflow-hidden">
                <div class="card-body p-4 p-sm-5">
                    
                    <?php if (!$isResetMode): ?>
                        <!-- Request Reset Email Form -->
                        <div class="text-center mb-4">
                            <div class="p-3 bg-blue-50 text-blue-600 rounded-2xl d-inline-flex mb-3">
                                <i class="bi bi-key-fill fs-3"></i>
                            </div>
                            <h3 class="fw-bold text-slate-900 mb-1">Lupa Kata Sandi?</h3>
                            <p class="text-slate-500 small">Masukkan email terdaftar Anda untuk menerima tautan reset kata sandi</p>
                        </div>

                        <form id="formForgotPassword" action="<?= baseUrl('api/forgot-password.php') ?>" method="POST" class="needs-validation" novalidate>
                            <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
                            <input type="hidden" name="action" value="request">

                            <div class="mb-4">
                                <label for="email" class="form-label text-slate-700 small fw-semibold">Alamat Email</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-slate-50 border-slate-300 text-slate-500">
                                        <i class="bi bi-envelope"></i>
                                    </span>
                                    <input type="email" class="form-control border-slate-300 text-slate-900 placeholder-slate-400" id="email" name="email" placeholder="nama@domain.com" required autocomplete="email">
                                </div>
                                <div class="invalid-feedback">Silakan masukkan email yang valid.</div>
                            </div>

                            <button type="submit" id="btnForgot" class="btn btn-primary-accent w-100 py-3 rounded-xl fw-bold text-white shadow-sm d-flex align-items-center justify-content-center gap-2">
                                <span>Kirim Tautan Reset</span>
                                <i class="bi bi-send-fill"></i>
                            </button>
                        </form>

                    <?php else: ?>
                        <!-- Reset Password Form -->
                        <div class="text-center mb-4">
                            <div class="p-3 bg-blue-50 text-blue-600 rounded-2xl d-inline-flex mb-3">
                                <i class="bi bi-shield-lock-fill fs-3"></i>
                            </div>
                            <h3 class="fw-bold text-slate-900 mb-1">Buat Kata Sandi Baru</h3>
                            <p class="text-slate-500 small">Masukkan kata sandi baru untuk akun Anda</p>
                        </div>

                        <form id="formResetPassword" action="<?= baseUrl('api/forgot-password.php') ?>" method="POST" class="needs-validation" novalidate>
                            <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
                            <input type="hidden" name="action" value="reset">
                            <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">

                            <div class="mb-3">
                                <label for="new_password" class="form-label text-slate-700 small fw-semibold">Kata Sandi Baru (Min 8 Karakter)</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-slate-50 border-slate-300 text-slate-500">
                                        <i class="bi bi-lock"></i>
                                    </span>
                                    <input type="password" class="form-control border-slate-300 text-slate-900 placeholder-slate-400" id="new_password" name="new_password" placeholder="••••••••" minlength="8" required>
                                    <button type="button" class="btn btn-outline-secondary border-slate-300 text-slate-500 toggle-password" data-target="#new_password">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                </div>
                                <div class="invalid-feedback">Kata sandi minimal 8 karakter.</div>
                            </div>

                            <div class="mb-4">
                                <label for="confirm_password" class="form-label text-slate-700 small fw-semibold">Konfirmasi Kata Sandi Baru</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-slate-50 border-slate-300 text-slate-500">
                                        <i class="bi bi-shield-check"></i>
                                    </span>
                                    <input type="password" class="form-control border-slate-300 text-slate-900 placeholder-slate-400" id="confirm_password" name="confirm_password" placeholder="••••••••" minlength="8" required>
                                    <button type="button" class="btn btn-outline-secondary border-slate-300 text-slate-500 toggle-password" data-target="#confirm_password">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                </div>
                                <div class="invalid-feedback">Konfirmasi kata sandi harus sama.</div>
                            </div>

                            <button type="submit" id="btnReset" class="btn btn-primary-accent w-100 py-3 rounded-xl fw-bold text-white shadow-sm d-flex align-items-center justify-content-center gap-2">
                                <span>Simpan Kata Sandi Baru</span>
                                <i class="bi bi-check-lg"></i>
                            </button>
                        </form>
                    <?php endif; ?>

                    <!-- Footer Link -->
                    <div class="text-center mt-4 pt-3 border-top border-slate-100">
                        <p class="text-slate-500 small mb-0">
                            Ingat kata sandi Anda? 
                            <a href="<?= baseUrl('auth/login.php') ?>" class="text-blue-600 fw-bold text-decoration-none ms-1">Kembali ke Login</a>
                        </p>
                    </div>

                </div>
            </div>
        </div>
    </div>
</main>

<?php include __DIR__ . '/../includes/footer.php'; ?>
