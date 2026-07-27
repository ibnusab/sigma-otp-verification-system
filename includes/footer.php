<?php
/**
 * Global Footer Include
 * Sigma OTP System
 */
?>
<footer class="mt-auto border-top border-white-10 py-4 sigma-footer">
    <div class="container text-center">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-center gap-3">
            <p class="mb-0 text-slate-400 small">
                &copy; <?= date('Y') ?> <strong class="text-white">Sigma OTP Verification System</strong>. Built with Native PHP 8.2 & MySQL.
            </p>
            <div class="d-flex align-items-center gap-3 text-slate-400 small">
                <span class="d-flex align-items-center gap-1 text-emerald-400">
                    <span class="status-pulse bg-emerald-400"></span> PDO Prepared
                </span>
                <span>•</span>
                <span class="d-flex align-items-center gap-1 text-sky-400">
                    <i class="bi bi-shield-check"></i> Hashed OTP
                </span>
                <span>•</span>
                <span class="d-flex align-items-center gap-1 text-indigo-400">
                    <i class="bi bi-envelope-check"></i> PHPMailer
                </span>
            </div>
        </div>
    </div>
</footer>

<!-- Bootstrap 5.3 Bundle JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>

<!-- SweetAlert2 JS -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<!-- Custom Main JS -->
<script src="<?= baseUrl('assets/js/main.js') ?>"></script>
</body>
</html>
