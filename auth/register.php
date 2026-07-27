<?php
/**
 * Register Page
 * Sigma OTP System
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../classes/Auth.php';

$auth = new Auth();
$auth->requireGuest();

$pageTitle = 'Registrasi Akun Baru - Sigma OTP System';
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
                            <i class="bi bi-person-plus-fill fs-3"></i>
                        </div>
                        <h3 class="fw-bold text-slate-900 mb-1">Buat Akun Baru</h3>
                        <p class="text-slate-500 small">Daftarkan diri Anda untuk mengakses sistem terverifikasi OTP</p>
                    </div>

                    <!-- Register Form -->
                    <form id="formRegister" action="<?= baseUrl('api/register.php') ?>" method="POST" class="needs-validation" novalidate>
                        <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">

                        <!-- Full Name -->
                        <div class="mb-3">
                            <label for="fullname" class="form-label text-slate-700 small fw-semibold">Nama Lengkap</label>
                            <div class="input-group">
                                <span class="input-group-text bg-slate-50 border-slate-300 text-slate-500">
                                    <i class="bi bi-person"></i>
                                </span>
                                <input type="text" class="form-control border-slate-300 text-slate-900 placeholder-slate-400" id="fullname" name="fullname" placeholder="Masukkan nama lengkap" required autocomplete="name">
                            </div>
                            <div class="invalid-feedback">Nama lengkap wajib diisi.</div>
                        </div>

                        <!-- Email -->
                        <div class="mb-3">
                            <label for="email" class="form-label text-slate-700 small fw-semibold">Alamat Email</label>
                            <div class="input-group">
                                <span class="input-group-text bg-slate-50 border-slate-300 text-slate-500">
                                    <i class="bi bi-envelope"></i>
                                </span>
                                <input type="email" class="form-control border-slate-300 text-slate-900 placeholder-slate-400" id="email" name="email" placeholder="nama@domain.com" required autocomplete="email">
                            </div>
                            <div class="invalid-feedback">Silakan masukkan email yang valid.</div>
                        </div>

                        <!-- Password -->
                        <div class="mb-3">
                            <label for="password" class="form-label text-slate-700 small fw-semibold">Kata Sandi (Min 8 Karakter)</label>
                            <div class="input-group">
                                <span class="input-group-text bg-slate-50 border-slate-300 text-slate-500">
                                    <i class="bi bi-lock"></i>
                                </span>
                                <input type="password" class="form-control border-slate-300 text-slate-900 placeholder-slate-400" id="password" name="password" placeholder="••••••••" minlength="8" required>
                                <button type="button" class="btn btn-outline-secondary border-slate-300 text-slate-500 toggle-password" data-target="#password">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                            <div class="invalid-feedback">Kata sandi minimal 8 karakter.</div>
                        </div>

                        <!-- Confirm Password -->
                        <div class="mb-4">
                            <label for="confirm_password" class="form-label text-slate-700 small fw-semibold">Konfirmasi Kata Sandi</label>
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

                        <!-- Submit Button -->
                        <button type="submit" id="btnRegister" class="btn btn-primary-accent w-100 py-3 rounded-xl fw-bold text-white shadow-sm d-flex align-items-center justify-content-center gap-2">
                            <span>Daftar Sekarang</span>
                            <i class="bi bi-arrow-right"></i>
                        </button>
                    </form>

                    <!-- Footer Link -->
                    <div class="text-center mt-4 pt-3 border-top border-slate-100">
                        <p class="text-slate-500 small mb-0">
                            Sudah memiliki akun? 
                            <a href="<?= baseUrl('auth/login.php') ?>" class="text-blue-600 fw-bold text-decoration-none ms-1">Masuk di sini</a>
                        </p>
                    </div>

                </div>
            </div>
        </div>
    </div>
</main>

<?php include __DIR__ . '/../includes/footer.php'; ?>
