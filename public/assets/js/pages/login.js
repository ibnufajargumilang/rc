function initLoginPage() {
    const loginForm = document.getElementById('loginForm');
    if (!loginForm) {
        return;
    }
    const captchaModal = document.getElementById('captchaModal');
    const modalContent = captchaModal ? captchaModal.querySelector('.bg-white') : null;
    const verifyCaptchaBtn = document.getElementById('verifyCaptchaBtn');
    const cancelCaptchaBtn = document.getElementById('cancelCaptchaBtn');
    const captchaCanvas = document.getElementById('captchaCanvas');
    const refreshCaptchaBtn = document.getElementById('refreshCaptchaBtn');
    const captchaInputs = captchaModal ? captchaModal.querySelectorAll('.captcha-input') : [];

    const showModal = () => {
        if (!captchaModal || !modalContent) {
            Swal.fire({ icon: 'error', title: 'Error', text: 'Komponen verifikasi keamanan tidak ditemukan.' });
            return;
        }
        captchaModal.classList.remove('hidden');
        captchaModal.classList.add('flex');
        void modalContent.offsetWidth;
        modalContent.classList.remove('scale-95', 'opacity-0');
        modalContent.classList.add('scale-100', 'opacity-100');
        const firstInput = captchaModal.querySelector('.captcha-input');
        if (firstInput) firstInput.focus();
    };

    const hideModal = () => {
        if (!captchaModal || !modalContent) {
            return;
        }
        modalContent.classList.remove('scale-100', 'opacity-100');
        modalContent.classList.add('scale-95', 'opacity-0');
        setTimeout(() => {
            captchaModal.classList.add('hidden');
            captchaModal.classList.remove('flex');
        }, 300);
    };

    const drawCaptcha = (canvas, code) => {
        if (!canvas) return;
        const ctx = canvas.getContext('2d');
        const { width, height } = canvas;
        ctx.fillStyle = '#f1f5f9';
        ctx.fillRect(0, 0, width, height);
        for (let i = 0; i < 6; i++) {
            ctx.beginPath();
            ctx.moveTo(Math.random() * width, Math.random() * height);
            ctx.lineTo(Math.random() * width, Math.random() * height);
            ctx.strokeStyle = `rgba(0, 0, 0, ${Math.random() * 0.1 + 0.05})`;
            ctx.lineWidth = Math.random() + 0.5;
            ctx.stroke();
        }
        const chars = code.split('');
        const charWidth = width / (chars.length + 1);
        chars.forEach((char, i) => {
            ctx.font = `bold ${Math.random() * 8 + 26}px Inter`;
            ctx.fillStyle = `rgba(0,0,0,${Math.random() * 0.3 + 0.6})`;
            ctx.textAlign = 'center';
            ctx.textBaseline = 'middle';
            const x = charWidth * (i + 0.8);
            const y = height / 2 + (Math.random() - 0.5) * 10;
            ctx.translate(x, y);
            ctx.rotate((Math.random() - 0.5) * 0.3);
            ctx.fillText(char, 0, 0);
            ctx.setTransform(1, 0, 0, 1, 0, 0);
        });
    };

    if (captchaCanvas && captchaCanvas.dataset.code) {
        drawCaptcha(captchaCanvas, captchaCanvas.dataset.code);
    }

    const refreshCaptcha = async () => {
        try {
            const response = await fetch('captcha_generator.php');
            if (!response.ok) throw new Error(`HTTP error! status: ${response.status}`);
            const data = await response.json();
            if (data.code && captchaCanvas) {
                drawCaptcha(captchaCanvas, data.code);
            }
        } catch (error) {
            showToast('error', 'Gagal memuat kode keamanan baru.');
        }
    };

    if (refreshCaptchaBtn) {
        refreshCaptchaBtn.addEventListener('click', refreshCaptcha);
    }

    if (cancelCaptchaBtn) {
        cancelCaptchaBtn.addEventListener('click', hideModal);
    }

    if (captchaInputs.length > 0) {
        captchaInputs.forEach((input, index) => {
            input.addEventListener('input', () => {
                input.value = input.value.replace(/[^0-9]/g, '');
                if (input.value.length === 1 && index < captchaInputs.length - 1) {
                    captchaInputs[index + 1].focus();
                }
            });
            input.addEventListener('keydown', (e) => {
                if (e.key === 'Backspace' && input.value.length === 0 && index > 0) {
                    captchaInputs[index - 1].focus();
                }
            });
        });
    }

    const togglePassword = document.getElementById('togglePassword');
    const passwordInput = document.getElementById('password');
    if (togglePassword && passwordInput) {
        togglePassword.addEventListener('click', function () {
            const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
            passwordInput.setAttribute('type', type);
            this.classList.toggle('fa-eye');
            this.classList.toggle('fa-eye-slash');
        });
    }

    loginForm.addEventListener('submit', (e) => {
        e.preventDefault();
        showModal();
    });

    if (verifyCaptchaBtn) {
        verifyCaptchaBtn.addEventListener('click', async function () {
            const btn = this;
            btn.disabled = true;
            btn.innerHTML = `<i class="fas fa-spinner fa-spin mr-1"></i> Memverifikasi...`;

            const loginData = Object.fromEntries(new FormData(loginForm).entries());
            loginData.captcha = Array.from(captchaInputs).map(input => input.value).join('');

            try {
                const response = await fetch('auth.php?action=login', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(loginData)
                });
                const result = await response.json();

                if (result.success) {
                    hideModal();
                    Swal.fire({ icon: 'success', title: 'Login Berhasil!', timer: 1500, showConfirmButton: false })
                        .then(() => window.location.href = 'index.php?page=dashboard');
                } else {
                    Swal.fire({ icon: 'error', title: 'Gagal Login', text: result.message || 'Terjadi kesalahan.' });
                    refreshCaptcha();
                    captchaInputs.forEach(input => input.value = '');
                    if (captchaInputs.length > 0) captchaInputs[0].focus();
                }
            } catch (error) {
                Swal.fire({ icon: 'error', title: 'Error Jaringan', text: 'Tidak dapat terhubung ke server. Periksa koneksi Anda.' });
                refreshCaptcha();
            } finally {
                btn.disabled = false;
                btn.innerHTML = 'Verifikasi';
            }
        });
    }
}

document.addEventListener('DOMContentLoaded', () => {
    if (document.getElementById('loginForm')) {
        initLoginPage();
    }
});