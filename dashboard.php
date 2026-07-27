<?php
/**
 * Main User Dashboard
 * Sigma OTP System
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/classes/Auth.php';
require_once __DIR__ . '/classes/User.php';
require_once __DIR__ . '/classes/OTP.php';
require_once __DIR__ . '/classes/Database.php';

$auth = new Auth();
$auth->requireAuth();

$sessionUser = $auth->user();
$userModel = new User();
$otpManager = new OTP();

// Fetch fresh user record
$user = $userModel->findById((int)$sessionUser['id']);
if (!$user) {
    // Fallback to session user
    $user = $sessionUser;
}

$userId = (int)$user['id'];

// Real Database Queries for Dashboard Metrics
$lastLogin = $userModel->getLastLoginInfo($userId);
$loginStats = $userModel->getLoginStats($userId);
$otpStats = $otpManager->getOTPStats($userId);
$loginLogs = $userModel->getLoginLogs($userId, 10);

// Calculate Security Score Dynamically
$securityScore = 50;
if ($user['is_verified']) $securityScore += 30;
if (!empty($user['password'])) $securityScore += 15;
if ($loginStats['total_failed'] === 0) $securityScore += 5;

// Real System Engine Specs
$dbDriver = strtoupper(Database::getDriver());
$phpVersion = 'PHP ' . PHP_VERSION;
$memoryUsage = round(memory_get_usage(true) / 1024 / 1024, 2) . ' MB';

$pageTitle = 'Dashboard - Sigma OTP System';
include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/navbar.php';
?>

<main class="container py-4 my-2">

    <!-- Top Welcome Banner -->
    <div class="bg-white rounded-3xl p-4 p-md-5 mb-4 border border-slate-200 shadow-sm position-relative overflow-hidden">
        <div class="row align-items-center position-relative z-1">
            <div class="col-12 col-md-8">
                <div class="d-flex align-items-center flex-wrap gap-2 mb-2">
                    <?php if ($user['is_verified']): ?>
                        <span class="badge badge-active" id="badgeVerified">
                            <i class="bi bi-shield-check me-1"></i> Terverifikasi
                        </span>
                    <?php else: ?>
                        <span class="badge bg-amber-100 text-amber-700 border border-amber-200" id="badgeVerified">
                            <i class="bi bi-exclamation-triangle me-1"></i> Belum Verifikasi
                        </span>
                    <?php endif; ?>

                    <span class="badge badge-blue">
                        ID Akun: #<?= sprintf("%05d", $user['id']) ?>
                    </span>

                    <span class="badge bg-slate-100 text-slate-600 border border-slate-200 d-inline-flex align-items-center gap-1">
                        <span class="status-pulse bg-emerald-500 me-1"></span>
                        <span id="liveClockText"><?= date('H:i:s') ?> WIB</span>
                    </span>
                </div>
                <h1 class="fw-bold text-slate-900 mb-1 fs-2">
                    Selamat Datang, <span id="dashUserFullname"><?= htmlspecialchars($user['fullname']) ?></span>
                </h1>
                <p class="text-slate-500 mb-0">Sistem verifikasi OTP terproteksi aktif. Statistik dan log aktivitas diperbarui secara real-time dari database.</p>
            </div>
            <div class="col-12 col-md-4 text-md-end mt-3 mt-md-0 d-flex flex-column flex-sm-row justify-content-md-end gap-2">
                <button type="button" id="btnRefreshStats" class="btn btn-outline-primary rounded-xl px-3 py-2 text-blue-600 border-blue-200 font-semibold btn-sm d-inline-flex align-items-center justify-content-center gap-1.5">
                    <i class="bi bi-arrow-clockwise" id="iconRefresh"></i>
                    <span>Refresh Data</span>
                </button>
                <a href="<?= baseUrl('auth/logout.php') ?>" class="btn btn-outline-danger rounded-xl px-4 py-2 text-rose-600 border-rose-200 font-semibold btn-sm d-inline-flex align-items-center justify-content-center gap-1">
                    <i class="bi bi-box-arrow-right me-1"></i> Keluar
                </a>
            </div>
        </div>
    </div>

    <!-- Top 4 Dynamic Stats Grid -->
    <div class="row g-3 mb-4">
        <!-- Card 1: Account Status -->
        <div class="col-12 col-sm-6 col-lg-3">
            <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm h-100">
                <p class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">Status Akun</p>
                <div class="d-flex align-items-center justify-content-between">
                    <h3 class="text-2xl font-bold text-slate-900 mb-0" id="statAccountStatus">
                        <?= $user['is_verified'] ? 'Terverifikasi' : 'Pending' ?>
                    </h3>
                    <span class="badge badge-active" id="statAccountBadge">
                        <?= strtoupper($user['status']) ?>
                    </span>
                </div>
            </div>
        </div>

        <!-- Card 2: Security Health -->
        <div class="col-12 col-sm-6 col-lg-3">
            <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm h-100">
                <p class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">Skor Keamanan</p>
                <div class="d-flex align-items-center justify-content-between">
                    <h3 class="text-2xl font-bold text-blue-600 mb-0" id="statSecurityScore"><?= $securityScore ?>%</h3>
                    <span class="badge badge-blue">Proteksi Maksimal</span>
                </div>
            </div>
        </div>

        <!-- Card 3: Login Sessions -->
        <div class="col-12 col-sm-6 col-lg-3">
            <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm h-100">
                <p class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">Total Akses Login</p>
                <div class="d-flex align-items-center justify-content-between">
                    <h3 class="text-2xl font-bold text-slate-900 mb-0" id="statTotalLogins">
                        <?= $loginStats['total_success'] ?>
                    </h3>
                    <span class="text-slate-400 text-xs" id="statFailedLogins">
                        <?= $loginStats['total_failed'] ?> gagal
                    </span>
                </div>
            </div>
        </div>

        <!-- Card 4: OTP Requests -->
        <div class="col-12 col-sm-6 col-lg-3">
            <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm h-100">
                <p class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">Permintaan OTP (24 Jam)</p>
                <div class="d-flex align-items-center justify-content-between">
                    <h3 class="text-2xl font-bold text-slate-900 mb-0">
                        <span id="statOtp24h"><?= $otpStats['total_24h'] ?></span>
                        <span class="text-slate-400 text-sm font-normal"> / 24 jam</span>
                    </h3>
                    <span class="text-slate-400 text-xs" id="statOtpTotal">
                        Total: <?= $otpStats['total_all'] ?>
                    </span>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Visual Grid: Real Activity Logs Table + OTP System Card -->
    <div class="row g-4 mb-4">
        <!-- Recent Activity Logs Table -->
        <div class="col-12 col-lg-8">
            <div class="bg-white rounded-3xl border border-slate-200 shadow-sm overflow-hidden h-100 d-flex flex-column">
                <div class="px-4 py-3 px-md-4 border-bottom border-slate-100 d-flex justify-content-between align-items-center">
                    <div>
                        <h2 class="text-base font-bold text-slate-900 mb-0">Riwayat Akses & Log Login Real-time</h2>
                        <span class="text-xs text-slate-500">Catatan aktivitas sesi pengguna langsung dari database MySQL/SQLite</span>
                    </div>
                    <span class="badge bg-slate-100 text-slate-600 font-semibold px-3 py-1.5 rounded-full d-inline-flex align-items-center gap-1.5">
                        <span class="status-pulse bg-emerald-500"></span> IP Logged
                    </span>
                </div>
                <div class="table-responsive flex-grow-1">
                    <table class="table-sleek align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Waktu Access</th>
                                <th>Alamat IP</th>
                                <th>Perangkat / Browser</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody id="loginLogsTbody">
                            <?php if (empty($loginLogs)): ?>
                                <tr>
                                    <td colspan="4" class="text-center text-slate-400 py-4">Belum ada riwayat log aktivitas.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($loginLogs as $log): ?>
                                    <tr>
                                        <td class="fw-semibold text-slate-900">
                                            <?= date('M d, Y - H:i:s', strtotime($log['login_time'])) ?>
                                        </td>
                                        <td class="font-mono text-slate-600">
                                            <?= htmlspecialchars($log['ip_address']) ?>
                                        </td>
                                        <td class="text-slate-600 text-truncate max-w-250" title="<?= htmlspecialchars($log['browser']) ?>">
                                            <?= htmlspecialchars($log['browser']) ?>
                                        </td>
                                        <td>
                                            <?php if ($log['status'] === 'success'): ?>
                                                <span class="d-inline-flex align-items-center text-green-700 fw-semibold text-xs">
                                                    <span class="status-pulse me-2"></span> Berhasil
                                                </span>
                                            <?php else: ?>
                                                <span class="d-inline-flex align-items-center text-rose-600 fw-semibold text-xs">
                                                    <span class="w-2 h-2 bg-rose-500 rounded-circle me-2"></span> Gagal
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- OTP Rate Limit & System Metrics Card -->
        <div class="col-12 col-lg-4">
            <div class="bg-gradient-otp-card rounded-3xl p-4 p-md-4 text-white position-relative overflow-hidden shadow-lg h-100 d-flex flex-column justify-content-between">
                <div>
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <div class="w-10 h-10 bg-white/20 backdrop-blur-md rounded-xl d-flex align-items-center justify-content-center">
                            <i class="bi bi-shield-lock-fill fs-5 text-white"></i>
                        </div>
                        <span class="badge bg-white/20 text-white border border-white/30 text-xs px-2.5 py-1" id="systemDriverBadge">
                            <?= $dbDriver ?> ENGINE
                        </span>
                    </div>

                    <h2 class="text-xl font-bold mb-1">Status Proteksi OTP</h2>
                    <p class="text-white/80 text-xs mb-4">Verifikasi dua faktor aktif untuk akun <span id="dashUserEmail"><?= htmlspecialchars($user['email']) ?></span>.</p>

                    <!-- Visual Rate Limit Progress Box -->
                    <div class="bg-white/10 backdrop-blur-md p-3.5 rounded-2xl mb-3 border border-white/15">
                        <div class="d-flex justify-content-between align-items-center text-xs mb-1">
                            <span class="text-white/80 fw-semibold">Quota Resend OTP (15 Min)</span>
                            <span class="fw-bold text-emerald-300" id="rateLimitText">
                                <i class="bi bi-check-circle-fill me-1"></i> Sisa <?= $otpStats['remaining_resend'] ?>/<?= $otpStats['max_window'] ?>
                            </span>
                        </div>
                        <?php 
                        $resendPercent = ($otpStats['max_window'] > 0) ? ($otpStats['remaining_resend'] / $otpStats['max_window']) * 100 : 100;
                        ?>
                        <div class="progress mt-2" style="height: 6px; background: rgba(255,255,255,0.2);">
                            <div class="progress-bar bg-white transition-all" id="rateLimitBar" style="width: <?= $resendPercent ?>%;"></div>
                        </div>
                    </div>

                    <!-- System Real-time Spec Metrics -->
                    <div class="bg-white/10 backdrop-blur-md p-3 rounded-2xl border border-white/15 space-y-2">
                        <div class="d-flex justify-content-between align-items-center text-xs text-white/80">
                            <span>Sistem & Versi:</span>
                            <span class="text-white font-mono fw-bold" id="sysPhpVersion"><?= $phpVersion ?></span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center text-xs text-white/80">
                            <span>Memori Server:</span>
                            <span class="text-white font-mono fw-bold" id="sysMemoryUsage"><?= $memoryUsage ?></span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center text-xs text-white/80">
                            <span>Hash Password:</span>
                            <span class="text-white font-mono fw-bold">BCRYPT Cost 12</span>
                        </div>
                    </div>
                </div>

                <div class="pt-3 border-top border-white/10 mt-3">
                    <div class="d-flex justify-content-between align-items-center text-xs text-white/70">
                        <span>Database System:</span>
                        <span class="text-emerald-300 font-mono fw-bold d-inline-flex align-items-center gap-1">
                            <span class="status-pulse bg-emerald-400"></span> Online (Real-time)
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Detailed Account Info Cards Grid -->
    <div class="row g-4 mb-4">
        
        <!-- Profile Card -->
        <div class="col-12 col-md-6 col-lg-4">
            <div class="card glass-card border-0 h-100 rounded-3xl p-4 shadow-sm">
                <div class="d-flex align-items-center gap-3 mb-3">
                    <div class="p-2.5 bg-blue-50 text-blue-600 rounded-2xl">
                        <i class="bi bi-person-badge-fill fs-4"></i>
                    </div>
                    <div>
                        <h5 class="fw-bold text-slate-900 mb-0">Profil Pengguna</h5>
                        <p class="text-slate-500 small mb-0">Identitas utama terdaftar</p>
                    </div>
                </div>
                <hr class="border-slate-100 my-2">
                <div class="space-y-3 pt-2">
                    <div>
                        <span class="text-slate-400 text-xs font-semibold uppercase tracking-wider d-block mb-1">Nama Lengkap</span>
                        <strong class="text-slate-900 fs-6" id="cardFullname"><?= htmlspecialchars($user['fullname']) ?></strong>
                    </div>
                    <div>
                        <span class="text-slate-400 text-xs font-semibold uppercase tracking-wider d-block mb-1">Email Terdaftar</span>
                        <strong class="text-slate-900 fs-6" id="cardEmail"><?= htmlspecialchars($user['email']) ?></strong>
                    </div>
                    <div>
                        <span class="text-slate-400 text-xs font-semibold uppercase tracking-wider d-block mb-1">Status Verifikasi</span>
                        <span id="cardVerifiedBadge">
                            <?php if ($user['is_verified']): ?>
                                <span class="badge badge-active">
                                    <i class="bi bi-check-circle-fill me-1"></i> Akun Terverifikasi
                                </span>
                            <?php else: ?>
                                <span class="badge bg-amber-100 text-amber-700">
                                    <i class="bi bi-clock me-1"></i> Belum Verifikasi
                                </span>
                            <?php endif; ?>
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Registration & Activity Card -->
        <div class="col-12 col-md-6 col-lg-4">
            <div class="card glass-card border-0 h-100 rounded-3xl p-4 shadow-sm">
                <div class="d-flex align-items-center gap-3 mb-3">
                    <div class="p-2.5 bg-blue-50 text-blue-600 rounded-2xl">
                        <i class="bi bi-calendar-check-fill fs-4"></i>
                    </div>
                    <div>
                        <h5 class="fw-bold text-slate-900 mb-0">Riwayat Akun</h5>
                        <p class="text-slate-500 small mb-0">Tanggal registrasi & pembaruan</p>
                    </div>
                </div>
                <hr class="border-slate-100 my-2">
                <div class="space-y-3 pt-2">
                    <div>
                        <span class="text-slate-400 text-xs font-semibold uppercase tracking-wider d-block mb-1">Tanggal Registrasi</span>
                        <strong class="text-slate-900 fs-6" id="cardCreatedAt">
                            <?= date('d F Y, H:i', strtotime($user['created_at'])) ?> WIB
                        </strong>
                    </div>
                    <div>
                        <span class="text-slate-400 text-xs font-semibold uppercase tracking-wider d-block mb-1">Pembaruan Terakhir</span>
                        <strong class="text-slate-900 fs-6" id="cardUpdatedAt">
                            <?= date('d F Y, H:i', strtotime($user['updated_at'])) ?> WIB
                        </strong>
                    </div>
                    <div>
                        <span class="text-slate-400 text-xs font-semibold uppercase tracking-wider d-block mb-1">Status Keanggotaan</span>
                        <span class="badge badge-blue" id="cardStatusBadge">
                            <?= strtoupper($user['status']) ?>
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Security & Session Card -->
        <div class="col-12 col-md-12 col-lg-4">
            <div class="card glass-card border-0 h-100 rounded-3xl p-4 shadow-sm">
                <div class="d-flex align-items-center gap-3 mb-3">
                    <div class="p-2.5 bg-blue-50 text-blue-600 rounded-2xl">
                        <i class="bi bi-shield-lock-fill fs-4"></i>
                    </div>
                    <div>
                        <h5 class="fw-bold text-slate-900 mb-0">Sesi & Keamanan</h5>
                        <p class="text-slate-500 small mb-0">Aktivitas login perangkat</p>
                    </div>
                </div>
                <hr class="border-slate-100 my-2">
                <div class="space-y-3 pt-2">
                    <div>
                        <span class="text-slate-400 text-xs font-semibold uppercase tracking-wider d-block mb-1">IP Address Sesi</span>
                        <span class="font-mono text-blue-600 fw-bold fs-6" id="cardIpAddress">
                            <?= htmlspecialchars($lastLogin['ip_address'] ?? Auth::getClientIp()) ?>
                        </span>
                    </div>
                    <div>
                        <span class="text-slate-400 text-xs font-semibold uppercase tracking-wider d-block mb-1">Waktu Login Terakhir</span>
                        <strong class="text-slate-900 fs-6" id="cardLastLoginTime">
                            <?= !empty($lastLogin['login_time']) ? date('d F Y, H:i', strtotime($lastLogin['login_time'])) . ' WIB' : 'Sesi Aktif Sekarang' ?>
                        </strong>
                    </div>
                    <div>
                        <span class="text-slate-400 text-xs font-semibold uppercase tracking-wider d-block mb-1">Perangkat / Browser</span>
                        <span class="text-slate-600 small text-truncate d-block max-w-250" id="cardBrowser" title="<?= htmlspecialchars($lastLogin['browser'] ?? Auth::getUserAgent()) ?>">
                            <?= htmlspecialchars($lastLogin['browser'] ?? Auth::getUserAgent()) ?>
                        </span>
                    </div>
                </div>
            </div>
        </div>

    </div>

</main>

<?php include __DIR__ . '/includes/footer.php'; ?>
