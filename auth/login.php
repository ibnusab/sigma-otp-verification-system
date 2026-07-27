<?php
/**
 * Login Page
 * Sigma OTP System
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../classes/Auth.php';

$auth = new Auth();
$auth->requireGuest();

$pageTitle = 'Masuk Akun - Sigma OTP System';
include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/navbar.php';
?>

<main class="container my-auto py-5">
    <div class="row justify-content-center">
        <div class="col-12 col-md-8 col-lg-5">
            <div class="card glass-card border-0 shadow-2xl rounded-4 overflow-hidden">
                <div class="card-body p-4 p-sm-5">
                    
                    <!-- Header Title -->
                    <div class="text-center mb-4">
                        <div class="p-3 bg-blue-50 text-blue-600 rounded-2xl d-inline-flex mb-3">
                            <i class="bi bi-shield-lock-fill fs-3"></i>
                        </div>
                        <h3 class="fw-bold text-slate-900 mb-1">Selamat Datang Kembali</h3>
                        <p class="text-slate-500 small">Masuk menggunakan email dan kata sandi terdaftar Anda</p>
                    </div>

                    <!-- Alert message if redirected -->
                    <?php if (isset($_GET['error']) && $_GET['error'] === 'unauthorized'): ?>
                        <div class="alert alert-warning border-0 bg-amber-50 text-amber-800 small rounded-2xl mb-4 d-flex align-items-center gap-2">
                            <i class="bi bi-exclamation-triangle-fill fs-5 text-amber-600"></i>
                            <div>Silakan masuk terlebih dahulu untuk mengakses halaman tersebut.</div>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($_SESSION['pending_otp_user_id'])): ?>
                        <div class="alert alert-info border-blue-200 bg-blue-50 text-blue-900 small rounded-2xl mb-4 p-3 d-flex align-items-center justify-content-between gap-2 shadow-sm">
                            <div class="d-flex align-items-center gap-2">
                                <i class="bi bi-shield-exclamation text-blue-600 fs-5"></i>
                                <div>
                                    <strong class="d-block">Verifikasi Belum Selesai</strong>
                                    <span class="text-xs text-blue-700">Email: <?= htmlspecialchars($_SESSION['pending_otp_email'] ?? '') ?></span>
                                </div>
                            </div>
                            <a href="<?= baseUrl('auth/verify.php') ?>" class="btn btn-sm btn-primary-accent text-white font-bold rounded-xl px-3 py-1.5 text-xs text-nowrap">
                                Input OTP <i class="bi bi-arrow-right"></i>
                            </a>
                        </div>
                    <?php endif; ?>

                    <!-- Login Form -->
                    <form id="formLogin" action="<?= baseUrl('api/login.php') ?>" method="POST" class="needs-validation" novalidate>
                        <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">

                        <!-- Email -->
                        <div class="mb-3">
                            <label for="email" class="form-label text-slate-700 small fw-semibold">Alamat Email</label>
                            <div class="input-group">
                                <span class="input-group-text bg-slate-50 border-slate-300 text-slate-500">
                                    <i class="bi bi-envelope"></i>
                                </span>
                                <input type="email" class="form-control border-slate-300 text-slate-900 placeholder-slate-400" id="email" name="email" placeholder="nama@domain.com" required autocomplete="email">
                            </div>
                            <div class="invalid-feedback">Masukkan email yang valid.</div>
                        </div>

                        <!-- Password -->
                        <div class="mb-3">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <label for="password" class="form-label text-slate-700 small fw-semibold mb-0">Kata Sandi</label>
                                <a href="<?= baseUrl('auth/forgot-password.php') ?>" class="small text-blue-600 fw-semibold text-decoration-none">Lupa Kata Sandi?</a>
                            </div>
                            <div class="input-group">
                                <span class="input-group-text bg-slate-50 border-slate-300 text-slate-500">
                                    <i class="bi bi-lock"></i>
                                </span>
                                <input type="password" class="form-control border-slate-300 text-slate-900 placeholder-slate-400" id="password" name="password" placeholder="••••••••" required>
                                <button type="button" class="btn btn-outline-secondary border-slate-300 text-slate-500 toggle-password" data-target="#password">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                            <div class="invalid-feedback">Masukkan kata sandi Anda.</div>
                        </div>

                        <!-- Submit Button -->
                        <button type="submit" id="btnLogin" class="btn btn-primary-accent w-100 py-3 rounded-xl fw-bold text-white shadow-sm d-flex align-items-center justify-content-center gap-2 mt-4">
                            <span>Masuk Sekarang</span>
                            <i class="bi bi-box-arrow-in-right"></i>
                        </button>
                    </form>

                    <!-- Footer Link -->
                    <div class="text-center mt-4 pt-3 border-top border-slate-100">
                        <p class="text-slate-500 small mb-0">
                            Belum memiliki akun? 
                            <a href="<?= baseUrl('auth/register.php') ?>" class="text-blue-600 fw-bold text-decoration-none ms-1">Daftar sekarang</a>
                        </p>
                    </div>

                </div>
            </div>
        </div>
    </div>
</main>

<?php include __DIR__ . '/../includes/footer.php'; ?>
