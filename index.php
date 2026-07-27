<?php
/**
 * Main Index Entry Point
 * Sigma OTP System
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/classes/Auth.php';

$auth = new Auth();

if ($auth->check()) {
    header('Location: ' . baseUrl('dashboard.php'));
    exit;
}

$pageTitle = 'Sigma OTP Verification System - PHP Native & MySQL';
include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/navbar.php';
?>

<main class="container my-auto py-5">
    <div class="row align-items-center justify-content-center min-vh-75 py-4">
        <div class="col-12 col-lg-8 text-center">
            
            <!-- Hero Badge -->
            <div class="d-inline-flex align-items-center gap-2 bg-blue-50 border border-blue-100 text-blue-700 px-3.5 py-1.5 rounded-full mb-4 shadow-sm">
                <span class="status-pulse"></span>
                <span class="fw-semibold text-xs tracking-wide">Native PHP 8.2 & MySQL Production Ready OTP</span>
            </div>

            <!-- Title -->
            <h1 class="display-4 fw-extrabold text-slate-900 mb-3 tracking-tight">
                Sistem Verifikasi OTP <br class="d-none d-md-block">
                <span class="text-blue-600">Aman, Modern & Responsif</span>
            </h1>

            <p class="lead text-slate-600 mx-auto max-w-650 mb-5 fs-5">
                Solusi verifikasi dua faktor (2FA) menggunakan One Time Password (OTP) 6-digit ter-enkripsi <code class="bg-slate-100 text-slate-800 px-2 py-0.5 rounded text-sm font-mono">password_hash()</code>, terintegrasi PHPMailer SMTP, rate limiting, dan antarmuka modern Sleek Interface.
            </p>

            <!-- Action Buttons -->
            <div class="d-flex flex-column flex-sm-row justify-content-center gap-3 mb-5">
                <a href="<?= baseUrl('auth/register.php') ?>" class="btn btn-primary-accent btn-lg rounded-xl px-5 py-3 fw-bold shadow-sm d-inline-flex align-items-center justify-content-center gap-2">
                    <i class="bi bi-person-plus-fill fs-5"></i>
                    <span>Daftar Akun Baru</span>
                </a>
                <a href="<?= baseUrl('auth/login.php') ?>" class="btn btn-outline-secondary btn-lg rounded-xl px-5 py-3 fw-bold border-slate-300 text-slate-700 hover:bg-slate-50 d-inline-flex align-items-center justify-content-center gap-2">
                    <i class="bi bi-box-arrow-in-right fs-5"></i>
                    <span>Masuk Ke Akun</span>
                </a>
            </div>

            <!-- Feature Cards Grid -->
            <div class="row g-4 text-start mt-2">
                <div class="col-12 col-md-4">
                    <div class="bg-white border border-slate-200 rounded-3xl p-4 h-100 shadow-sm">
                        <div class="p-3 bg-blue-50 text-blue-600 rounded-2xl d-inline-block mb-3">
                            <i class="bi bi-lock-fill fs-4"></i>
                        </div>
                        <h5 class="fw-bold text-slate-900 mb-2">Hashed OTP</h5>
                        <p class="text-slate-500 small mb-0">OTP tidak disimpan mentah. Di-hash menggunakan bcrypt <code class="text-xs">password_hash()</code> demi keamanan terenkripsi.</p>
                    </div>
                </div>
                <div class="col-12 col-md-4">
                    <div class="bg-white border border-slate-200 rounded-3xl p-4 h-100 shadow-sm">
                        <div class="p-3 bg-emerald-50 text-emerald-600 rounded-2xl d-inline-block mb-3">
                            <i class="bi bi-shield-slash-fill fs-4"></i>
                        </div>
                        <h5 class="fw-bold text-slate-900 mb-2">Rate Limiting</h5>
                        <p class="text-slate-500 small mb-0">Pembatasan kirim ulang maksimal 3x dalam 15 menit untuk mencegah spam & serangan brute-force.</p>
                    </div>
                </div>
                <div class="col-12 col-md-4">
                    <div class="bg-white border border-slate-200 rounded-3xl p-4 h-100 shadow-sm">
                        <div class="p-3 bg-indigo-50 text-indigo-600 rounded-2xl d-inline-block mb-3">
                            <i class="bi bi-envelope-at-fill fs-4"></i>
                        </div>
                        <h5 class="fw-bold text-slate-900 mb-2">PHPMailer SMTP</h5>
                        <p class="text-slate-500 small mb-0">Pengiriman email otomatis menggunakan PHPMailer dengan template HTML profesional yang responsif.</p>
                    </div>
                </div>
            </div>

        </div>
    </div>
</main>

<?php include __DIR__ . '/includes/footer.php'; ?>
