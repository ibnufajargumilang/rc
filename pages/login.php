<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start([
        'cookie_httponly' => true,
        'cookie_secure' => isset($_SERVER['HTTPS']),
        'cookie_samesite' => 'Lax'
    ]);
}
require_once __DIR__ . '/../backend/functions.php';

if (empty($_SESSION['captcha_code'])) {
    $_SESSION['captcha_code'] = substr(str_shuffle("0123456789"), 0, 6);
}
$captcha_code = $_SESSION['captcha_code'];
$csrf_token = generate_csrf_token();
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - RECON</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap');

        body {
            font-family: 'Inter', sans-serif;
            background-color: #f3f4f6;
        }

        .captcha-container {
            display: flex;
            gap: 10px;
        }

        .captcha-input {
            width: 45px;
            height: 50px;
            text-align: center;
            font-size: 1.5rem;
            border: 1px solid #d1d5db;
            border-radius: 0.5rem;
            caret-color: transparent;
        }

        .captcha-input:focus {
            outline: none;
            border-color: #3b82f6;
            box-shadow: 0 0 0 2px rgba(59, 130, 246, 0.4);
        }

        #captchaModal .bg-white {
            transition-property: transform, opacity;
            transition-timing-function: cubic-bezier(0.4, 0, 0.2, 1);
            transition-duration: 300ms;
        }

        #captchaModal.hidden .bg-white {
            transform: scale(0.95);
            opacity: 0;
        }

        #captchaModal:not(.hidden) .bg-white {
            transform: scale(1);
            opacity: 1;
        }
    </style>
</head>

<body>
    <div class="flex items-center justify-center min-h-screen">
        <div class="flex w-full max-w-4xl bg-white shadow-2xl rounded-2xl overflow-hidden">
            <div class="hidden md:flex flex-col justify-center items-center w-1/2 bg-gray-900 text-white p-12 text-center">
                <div class="bg-blue-600 p-5 rounded-full mb-4 shadow-lg">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-16 w-16 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
                <h1 class="text-4xl font-bold">RECON</h1>
                <p class="mt-2 text-lg text-gray-300">Sistem Rekonsiliasi Keuangan</p>
            </div>
            <div class="w-full md:w-1/2 p-8 md:p-14">
                <h2 class="text-3xl font-bold text-gray-800">Selamat Datang</h2>
                <p class="mt-2 text-gray-600">Silakan masuk menggunakan akun Anda.</p>
                <form id="loginForm" class="mt-8" method="POST" novalidate>
                    <input type="hidden" name="csrf_token" value="<?php echo e($csrf_token); ?>">
                    <div class="mb-5">
                        <label for="username" class="block mb-2 text-sm font-medium text-gray-700">Username</label>
                        <div class="relative">
                            <i class="fa fa-user absolute left-4 top-1/2 -translate-y-1/2 text-gray-400"></i>
                            <input type="text" id="username" name="username" class="w-full py-3 pl-12 pr-4 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500" placeholder="Masukkan username" required value="admin">
                        </div>
                    </div>
                    <div class="mb-6">
                        <label for="password" class="block mb-2 text-sm font-medium text-gray-700">Password</label>
                        <div class="relative">
                            <i class="fa fa-lock absolute left-4 top-1/2 -translate-y-1/2 text-gray-400"></i>
                            <input type="password" id="password" name="password" class="w-full py-3 pl-12 pr-12 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500" placeholder="••••••••" required value="admin123">
                            <i id="togglePassword" class="fa fa-eye-slash absolute right-4 top-1/2 -translate-y-1/2 text-gray-400 cursor-pointer"></i>
                        </div>
                    </div>
                    <button type="submit" class="w-full py-3 mt-4 font-semibold text-white bg-gray-800 rounded-lg hover:bg-black focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-gray-800 transition duration-150 ease-in-out">Masuk</button>
                </form>
                <div class="mt-8 text-xs text-center text-gray-500">
                    <span>Copyright &copy; <?php echo date('Y'); ?>. RECON.</span>
                </div>
            </div>
        </div>
    </div>

    <div id="captchaModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black bg-opacity-50 transition-opacity duration-300">
        <div class="bg-white p-8 rounded-lg shadow-xl w-full max-w-md transform transition-all scale-95 opacity-0">
            <h3 class="text-xl font-bold text-center mb-4 text-gray-800">Verifikasi Keamanan</h3>
            <p class="text-center text-gray-600 mb-6">Masukkan kode di bawah ini untuk melanjutkan.</p>
            <div class="flex items-center justify-center gap-4 mb-6">
                <canvas id="captchaCanvas" width="200" height="50" class="bg-gray-100 rounded-lg border border-gray-300" data-code="<?php echo e($captcha_code); ?>"></canvas>
                <button type="button" id="refreshCaptchaBtn" class="p-2 text-blue-600 hover:text-blue-800 rounded-full hover:bg-gray-100 focus:outline-none focus:ring-2 focus:ring-offset-1 focus:ring-blue-500" title="Refresh Kode">
                    <i class="fas fa-sync-alt fa-lg"></i>
                </button>
            </div>
            <div class="captcha-container justify-center mb-6">
                <input type="text" name="captcha[]" class="captcha-input" maxlength="1" required pattern="[0-9]*" inputmode="numeric">
                <input type="text" name="captcha[]" class="captcha-input" maxlength="1" required pattern="[0-9]*" inputmode="numeric">
                <input type="text" name="captcha[]" class="captcha-input" maxlength="1" required pattern="[0-9]*" inputmode="numeric">
                <input type="text" name="captcha[]" class="captcha-input" maxlength="1" required pattern="[0-9]*" inputmode="numeric">
                <input type="text" name="captcha[]" class="captcha-input" maxlength="1" required pattern="[0-9]*" inputmode="numeric">
                <input type="text" name="captcha[]" class="captcha-input" maxlength="1" required pattern="[0-9]*" inputmode="numeric">
            </div>
            <div class="flex justify-end gap-4">
                <button type="button" id="cancelCaptchaBtn" class="px-6 py-2 bg-gray-200 text-gray-800 rounded-lg hover:bg-gray-300 transition duration-150 ease-in-out">Batal</button>
                <button type="button" id="verifyCaptchaBtn" class="px-6 py-2 bg-gray-800 text-white rounded-lg hover:bg-black transition duration-150 ease-in-out">Verifikasi</button>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script src="assets/js/helpers.js"></script>

    <script src="assets/js/pages/login.js"></script>

</body>

</html>