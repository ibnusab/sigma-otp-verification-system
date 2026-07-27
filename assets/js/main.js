/**
 * Main Client Application JavaScript
 * Sigma OTP Verification System
 */

document.addEventListener('DOMContentLoaded', function () {
    
    // Get CSRF Token from meta tag
    const csrfMeta = document.querySelector('meta[name="csrf-token"]');
    const csrfToken = csrfMeta ? csrfMeta.getAttribute('content') : '';

    // Initialize SweetAlert2 Toast
    const Toast = Swal.mixin({
        toast: true,
        position: 'top-end',
        showConfirmButton: false,
        timer: 3500,
        timerProgressBar: true,
        background: '#0f172a',
        color: '#f8fafc',
        didOpen: (toast) => {
            toast.addEventListener('mouseenter', Swal.stopTimer);
            toast.addEventListener('mouseleave', Swal.resumeTimer);
        }
    });

    // Toggle Password Visibility
    document.querySelectorAll('.toggle-password').forEach(button => {
        button.addEventListener('click', function () {
            const targetSelector = this.getAttribute('data-target');
            const targetInput = document.querySelector(targetSelector);
            const icon = this.querySelector('i');

            if (targetInput) {
                if (targetInput.type === 'password') {
                    targetInput.type = 'text';
                    icon.classList.replace('bi-eye', 'bi-eye-slash');
                } else {
                    targetInput.type = 'password';
                    icon.classList.replace('bi-eye-slash', 'bi-eye');
                }
            }
        });
    });

    /* ========================================================
       OTP DIGIT INPUT & TIMER LOGIC
       ======================================================== */
    const otpDigits = document.querySelectorAll('.otp-digit');
    const hiddenOtpInput = document.getElementById('otp_code');

    if (otpDigits.length > 0) {
        
        // Auto focus first OTP digit box
        otpDigits[0].focus();

        const updateHiddenOtp = () => {
            let code = '';
            otpDigits.forEach(input => {
                code += input.value.trim();
            });
            if (hiddenOtpInput) {
                hiddenOtpInput.value = code;
            }
        };

        otpDigits.forEach((digitInput, index) => {
            // Numeric filter & Auto advance
            digitInput.addEventListener('input', function (e) {
                this.value = this.value.replace(/[^0-9]/g, '');
                if (this.value.length === 1 && index < otpDigits.length - 1) {
                    otpDigits[index + 1].focus();
                }
                updateHiddenOtp();
            });

            // Backspace navigation
            digitInput.addEventListener('keydown', function (e) {
                if (e.key === 'Backspace' && !this.value && index > 0) {
                    otpDigits[index - 1].focus();
                }
            });

            // Handle Paste event
            digitInput.addEventListener('paste', function (e) {
                e.preventDefault();
                const pastedData = (e.clipboardData || window.clipboardData).getData('text').trim();
                if (/^[0-9]{6}$/.test(pastedData)) {
                    pastedData.split('').forEach((char, idx) => {
                        if (otpDigits[idx]) {
                            otpDigits[idx].value = char;
                        }
                    });
                    otpDigits[5].focus();
                    updateHiddenOtp();
                }
            });
        });

        // OTP Countdown Timer Widget
        const timerElement = document.getElementById('otpTimer');
        if (timerElement) {
            let totalSeconds = 300; // 5 minutes
            const timerInterval = setInterval(() => {
                const minutes = Math.floor(totalSeconds / 60);
                const seconds = totalSeconds % 60;
                
                timerElement.textContent = 
                    `${String(minutes).padStart(2, '0')}:${String(seconds).padStart(2, '0')}`;

                if (totalSeconds <= 0) {
                    clearInterval(timerInterval);
                    timerElement.textContent = "KADALUARSA";
                    timerElement.classList.replace('text-warning', 'text-danger');
                } else {
                    totalSeconds--;
                }
            }, 1000);
        }
    }

    /* ========================================================
       AJAX FORM SUBMISSION HANDLERS
       ======================================================== */

    // Helper for AJAX Fetch API POST
    async function submitFormAjax(formElement, submitButton, loadingText = 'Memproses...') {
        const originalBtnHtml = submitButton ? submitButton.innerHTML : '';
        if (submitButton) {
            submitButton.disabled = true;
            submitButton.innerHTML = `<span class="spinner-border spinner-border-sm me-2"></span>${loadingText}`;
        }

        try {
            const formData = new FormData(formElement);
            const actionUrl = formElement.getAttribute('action');

            const response = await fetch(actionUrl, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                },
                body: formData
            });

            let result;
            const responseText = await response.text();
            try {
                result = JSON.parse(responseText);
            } catch (jsonErr) {
                console.error('JSON Parse Error:', jsonErr, 'Response Text:', responseText);
                throw new Error('Respon dari server tidak dalam format JSON yang valid.');
            }

            if (result.status === 'success') {
                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil!',
                    text: result.message,
                    timer: 2000,
                    showConfirmButton: false
                }).then(() => {
                    if (result.data && result.data.redirect) {
                        window.location.href = result.data.redirect;
                    }
                });
            } else if (result.status === 'warning') {
                Swal.fire({
                    icon: 'warning',
                    title: 'Perhatian',
                    text: result.message,
                    confirmButtonText: 'Lanjutkan Verifikasi',
                    confirmButtonColor: '#0284c7'
                }).then(() => {
                    if (result.data && result.data.redirect) {
                        window.location.href = result.data.redirect;
                    }
                });
            } else {
                Swal.fire({
                    icon: 'error',
                    title: 'Gagal!',
                    text: result.message || 'Terjadi kesalahan.',
                    confirmButtonColor: '#f43f5e'
                });
            }
        } catch (error) {
            console.error('AJAX Error:', error);
            Swal.fire({
                icon: 'error',
                title: 'Kesalahan Sistem',
                text: error.message || 'Gagal terhubung ke server. Silakan coba beberapa saat lagi.',
                confirmButtonColor: '#f43f5e'
            });
        } finally {
            if (submitButton) {
                submitButton.disabled = false;
                submitButton.innerHTML = originalBtnHtml;
            }
        }
    }

    // Register Form Handler
    const formRegister = document.getElementById('formRegister');
    if (formRegister) {
        formRegister.addEventListener('submit', function (e) {
            e.preventDefault();
            if (!this.checkValidity()) {
                e.stopPropagation();
                this.classList.add('was-validated');
                return;
            }
            const btnRegister = document.getElementById('btnRegister');
            submitFormAjax(this, btnRegister, 'Mendaftarkan Akun...');
        });
    }

    // Login Form Handler
    const formLogin = document.getElementById('formLogin');
    if (formLogin) {
        formLogin.addEventListener('submit', function (e) {
            e.preventDefault();
            if (!this.checkValidity()) {
                e.stopPropagation();
                this.classList.add('was-validated');
                return;
            }
            const btnLogin = document.getElementById('btnLogin');
            submitFormAjax(this, btnLogin, 'Memverifikasi Credentials...');
        });
    }

    // Auto Fill OTP Button Handler (Demo Mode)
    const btnAutoFillOtp = document.getElementById('btnAutoFillOtp');
    if (btnAutoFillOtp && otpDigits.length === 6) {
        btnAutoFillOtp.addEventListener('click', function () {
            const code = this.getAttribute('data-code') || '';
            if (code.length === 6) {
                code.split('').forEach((digit, i) => {
                    if (otpDigits[i]) {
                        otpDigits[i].value = digit;
                    }
                });
                if (hiddenOtpInput) {
                    hiddenOtpInput.value = code;
                }
                otpDigits[5].focus();
                Toast.fire({
                    icon: 'info',
                    title: 'Kode OTP Terisi Otomatis!'
                });
            }
        });
    }

    // Verify OTP Form Handler
    const formVerifyOtp = document.getElementById('formVerifyOtp');
    if (formVerifyOtp) {
        formVerifyOtp.addEventListener('submit', function (e) {
            e.preventDefault();
            const btnVerify = document.getElementById('btnVerify');
            const otpValue = hiddenOtpInput ? hiddenOtpInput.value : '';

            if (!otpValue || otpValue.length < 6) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Kode OTP Tidak Lengkap',
                    text: 'Silakan masukkan 6 digit angka kode OTP.',
                    confirmButtonColor: '#0284c7'
                });
                return;
            }

            submitFormAjax(this, btnVerify, 'Memverifikasi OTP...');
        });
    }

    // Resend OTP Button Handler
    const btnResendOtp = document.getElementById('btnResendOtp');
    if (btnResendOtp) {
        btnResendOtp.addEventListener('click', async function () {
            const resendUrl = this.getAttribute('data-url');
            
            Swal.fire({
                title: 'Mengirim Ulang OTP...',
                text: 'Mohon tunggu sejenak',
                allowOutsideClick: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });

            try {
                const formData = new FormData();
                formData.append('csrf_token', csrfToken);
                const emailInput = document.querySelector('input[name="email"]');
                if (emailInput && emailInput.value) {
                    formData.append('email', emailInput.value);
                }

                const response = await fetch(resendUrl, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: formData
                });

                const result = await response.json();

                if (result.status === 'success') {
                    Toast.fire({
                        icon: 'success',
                        title: 'Kode OTP Baru Berhasil Dikirim!'
                    });

                    // Clear digit boxes
                    otpDigits.forEach(input => input.value = '');
                    if (hiddenOtpInput) hiddenOtpInput.value = '';
                    if (otpDigits[0]) otpDigits[0].focus();

                    // Update demo OTP code if returned
                    if (result.data && result.data.dev_info && result.data.dev_info.dev_otp) {
                        const newOtp = result.data.dev_info.dev_otp;
                        const displayEl = document.getElementById('demoOtpDisplay');
                        const autoFillBtn = document.getElementById('btnAutoFillOtp');
                        if (displayEl) displayEl.textContent = newOtp;
                        if (autoFillBtn) autoFillBtn.setAttribute('data-code', newOtp);
                    }

                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Gagal Kirim Ulang',
                        text: result.message,
                        confirmButtonColor: '#f43f5e'
                    });
                }
            } catch (err) {
                Swal.fire({
                    icon: 'error',
                    title: 'Kesalahan Jaringan',
                    text: 'Gagal mengirim ulang kode OTP.',
                    confirmButtonColor: '#f43f5e'
                });
            }
        });
    }

    // Forgot Password Form Handler
    const formForgotPassword = document.getElementById('formForgotPassword');
    if (formForgotPassword) {
        formForgotPassword.addEventListener('submit', function (e) {
            e.preventDefault();
            if (!this.checkValidity()) {
                e.stopPropagation();
                this.classList.add('was-validated');
                return;
            }
            const btnForgot = document.getElementById('btnForgot');
            submitFormAjax(this, btnForgot, 'Mengirim Email Reset...');
        });
    }

    // Reset Password Form Handler
    const formResetPassword = document.getElementById('formResetPassword');
    if (formResetPassword) {
        formResetPassword.addEventListener('submit', function (e) {
            e.preventDefault();
            if (!this.checkValidity()) {
                e.stopPropagation();
                this.classList.add('was-validated');
                return;
            }
            const btnReset = document.getElementById('btnReset');
            submitFormAjax(this, btnReset, 'Memperbarui Kata Sandi...');
        });
    }

    /* ========================================================
       REAL-TIME DASHBOARD AUTO-REFRESH & METRICS SYNC
       ======================================================== */
    const btnRefreshStats = document.getElementById('btnRefreshStats');
    const liveClockText = document.getElementById('liveClockText');

    // Live Clock Ticker
    if (liveClockText) {
        setInterval(() => {
            const now = new Date();
            const hours = String(now.getHours()).padStart(2, '0');
            const minutes = String(now.getMinutes()).padStart(2, '0');
            const seconds = String(now.getSeconds()).padStart(2, '0');
            liveClockText.textContent = `${hours}:${minutes}:${seconds} WIB`;
        }, 1000);
    }

    // Function to fetch and update real-time dashboard stats
    async function updateDashboardMetrics(isManual = false) {
        if (!btnRefreshStats && !document.getElementById('statAccountStatus')) return;

        const iconRefresh = document.getElementById('iconRefresh');
        if (iconRefresh) iconRefresh.classList.add('spin-icon');

        try {
            const response = await fetch('/api/dashboard-stats.php', {
                method: 'GET',
                credentials: 'same-origin',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                }
            });

            if (!response.ok) return;

            const res = await response.json();
            if (res.status === 'success' && res.data) {
                const data = res.data;
                const user = data.user;
                const loginStats = data.login_stats;
                const otpStats = data.otp_stats;
                const logs = data.logs;
                const sys = data.system;

                // Update Cards
                const statAccStatus = document.getElementById('statAccountStatus');
                if (statAccStatus) statAccStatus.textContent = user.is_verified ? 'Terverifikasi' : 'Pending';

                const statScore = document.getElementById('statSecurityScore');
                if (statScore) statScore.textContent = sys.security_score;

                const statTotalLogins = document.getElementById('statTotalLogins');
                if (statTotalLogins) statTotalLogins.textContent = loginStats.total_success;

                const statFailedLogins = document.getElementById('statFailedLogins');
                if (statFailedLogins) statFailedLogins.textContent = `${loginStats.total_failed} gagal`;

                const statOtp24h = document.getElementById('statOtp24h');
                if (statOtp24h) statOtp24h.textContent = otpStats.total_24h;

                const statOtpTotal = document.getElementById('statOtpTotal');
                if (statOtpTotal) statOtpTotal.textContent = `Total: ${otpStats.total_all}`;

                // Update Rate Limit Status
                const rateLimitText = document.getElementById('rateLimitText');
                if (rateLimitText) {
                    rateLimitText.innerHTML = `<i class="bi bi-check-circle-fill me-1"></i> Sisa ${otpStats.remaining_resend}/${otpStats.max_window}`;
                }

                const rateLimitBar = document.getElementById('rateLimitBar');
                if (rateLimitBar && otpStats.max_window > 0) {
                    const pct = (otpStats.remaining_resend / otpStats.max_window) * 100;
                    rateLimitBar.style.width = `${pct}%`;
                }

                // Update System Badges
                const sysMemoryUsage = document.getElementById('sysMemoryUsage');
                if (sysMemoryUsage) sysMemoryUsage.textContent = sys.memory_usage;

                const systemDriverBadge = document.getElementById('systemDriverBadge');
                if (systemDriverBadge) systemDriverBadge.textContent = `${sys.db_driver} ENGINE`;

                // Update Table Logs
                const tbody = document.getElementById('loginLogsTbody');
                if (tbody && Array.isArray(logs)) {
                    if (logs.length === 0) {
                        tbody.innerHTML = `<tr><td colspan="4" class="text-center text-slate-400 py-4">Belum ada riwayat log aktivitas.</td></tr>`;
                    } else {
                        tbody.innerHTML = logs.map(log => {
                            const isSuccess = log.status === 'success';
                            const badge = isSuccess
                                ? `<span class="d-inline-flex align-items-center text-green-700 fw-semibold text-xs"><span class="status-pulse me-2"></span> Berhasil</span>`
                                : `<span class="d-inline-flex align-items-center text-rose-600 fw-semibold text-xs"><span class="w-2 h-2 bg-rose-500 rounded-circle me-2"></span> Gagal</span>`;
                            
                            return `
                                <tr>
                                    <td class="fw-semibold text-slate-900">${log.login_time}</td>
                                    <td class="font-mono text-slate-600">${log.ip_address}</td>
                                    <td class="text-slate-600 text-truncate max-w-250" title="${log.browser}">${log.browser}</td>
                                    <td>${badge}</td>
                                </tr>
                            `;
                        }).join('');
                    }
                }

                if (isManual) {
                    Toast.fire({
                        icon: 'success',
                        title: 'Data Dashboard Terupdate!'
                    });
                }
            }
        } catch (e) {
            console.error('Failed to sync dashboard metrics:', e);
        } finally {
            if (iconRefresh) iconRefresh.classList.remove('spin-icon');
        }
    }

    if (btnRefreshStats) {
        btnRefreshStats.addEventListener('click', function () {
            updateDashboardMetrics(true);
        });

        // Auto-refresh stats every 15 seconds
        setInterval(() => {
            updateDashboardMetrics(false);
        }, 15000);
    }

});
