<?php
/**
 * Navigation Bar Include
 * Sigma OTP System
 */
require_once __DIR__ . '/../classes/Auth.php';
$authNavbar = new Auth();
$isLoggedIn = $authNavbar->check();
$currentUser = $isLoggedIn ? $authNavbar->user() : null;
?>
<nav class="navbar navbar-expand-lg border-bottom border-slate-200 sticky-top sigma-navbar py-2.5">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center gap-2 fw-bold text-slate-900 fs-5" href="<?= baseUrl() ?>">
            <div class="brand-icon-box">
                Σ
            </div>
            <span>Sigma<span class="text-blue-600">OTP</span></span>
        </a>

        <button class="navbar-toggler border-0 text-slate-700 shadow-none" type="button" data-bs-toggle="collapse" data-bs-target="#navbarSigma">
            <i class="bi bi-list fs-2"></i>
        </button>

        <div class="collapse navbar-collapse" id="navbarSigma">
            <ul class="navbar-nav ms-auto align-items-lg-center gap-2 mt-3 mt-lg-0">
                <?php if ($isLoggedIn && $currentUser): ?>
                    <li class="nav-item me-lg-2">
                        <a class="nav-link text-slate-700 fw-medium d-flex align-items-center gap-2 active" href="<?= baseUrl('dashboard.php') ?>">
                            <i class="bi bi-grid-1x2-fill text-blue-600"></i> Dashboard
                        </a>
                    </li>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle text-slate-900 d-flex align-items-center gap-3 bg-slate-50 px-3 py-1.5 rounded-xl border border-slate-200" href="#" role="button" data-bs-toggle="dropdown">
                            <div class="text-end d-none d-sm-block">
                                <span class="d-block fw-bold text-slate-900 lh-1 small"><?= htmlspecialchars($currentUser['fullname']) ?></span>
                                <span class="text-slate-500 text-xs">User Verified</span>
                            </div>
                            <div class="avatar-circle">
                                <?= strtoupper(substr($currentUser['fullname'], 0, 1)) ?>
                            </div>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end shadow-lg border-slate-200 mt-2 bg-white rounded-2xl p-2">
                            <li class="px-3 py-2 border-bottom border-slate-100">
                                <p class="mb-0 text-xs text-slate-400 uppercase font-bold tracking-wider">Terhubung Sebagai</p>
                                <p class="mb-0 fw-semibold text-slate-800 small text-truncate"><?= htmlspecialchars($currentUser['email']) ?></p>
                            </li>
                            <li>
                                <a class="dropdown-item py-2 text-rose-600 rounded-xl d-flex align-items-center gap-2 mt-1 small font-semibold" href="<?= baseUrl('auth/logout.php') ?>">
                                    <i class="bi bi-box-arrow-right"></i> Keluar Sesi
                                </a>
                            </li>
                        </ul>
                    </li>
                <?php else: ?>
                    <li class="nav-item me-lg-1">
                        <a class="nav-link <?= !empty($_SESSION['pending_otp_user_id']) ? 'text-amber-600 fw-bold' : 'text-slate-600 hover:text-slate-900 fw-semibold' ?> px-3 d-inline-flex align-items-center gap-1.5" href="<?= baseUrl('auth/verify.php') ?>">
                            <i class="bi bi-shield-check <?= !empty($_SESSION['pending_otp_user_id']) ? 'text-amber-600' : 'text-blue-600' ?>"></i> Verifikasi OTP
                            <?php if (!empty($_SESSION['pending_otp_user_id'])): ?>
                                <span class="badge bg-amber-500 text-white rounded-pill px-1.5 py-0.5 text-xs">Aktif</span>
                            <?php endif; ?>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link text-slate-600 hover:text-slate-900 fw-semibold px-3" href="<?= baseUrl('auth/login.php') ?>">
                            <i class="bi bi-box-arrow-in-right"></i> Masuk
                        </a>
                    </li>
                    <li class="nav-item ms-lg-2">
                        <a class="btn btn-primary-accent rounded-xl px-4 py-2 fw-semibold shadow-sm d-inline-flex align-items-center gap-2" href="<?= baseUrl('auth/register.php') ?>">
                            <i class="bi bi-person-plus-fill"></i> Registrasi
                        </a>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>
