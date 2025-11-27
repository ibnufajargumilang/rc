<?php
function handle_login($conn, $data)
{
    if (!isset($data['csrf_token']) || !verify_csrf_token($data['csrf_token'])) {
        return ['success' => false, 'message' => 'Sesi tidak valid. Silakan muat ulang halaman.', 'status' => 403];
    }

    $captcha = $data['captcha'] ?? '';
    if (empty($captcha) || !isset($_SESSION['captcha_code']) || strtolower($captcha) !== strtolower($_SESSION['captcha_code'])) {
        unset($_SESSION['captcha_code']);
        return ['success' => false, 'message' => 'Kode keamanan (Captcha) tidak sesuai.'];
    }
    unset($_SESSION['captcha_code']);

    $username = $data['username'] ?? '';
    $password = $data['password'] ?? '';

    if (empty($username) || empty($password)) {
        return ['success' => false, 'message' => 'Username dan password wajib diisi.', 'status' => 400];
    }

    $stmt = $conn->prepare("SELECT password, nama_lengkap FROM users WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();
        if (password_verify($password, $user['password'])) {
            session_regenerate_id(true);
            $_SESSION['loggedin'] = true;
            $_SESSION['username'] = $username;
            $_SESSION['nama_lengkap'] = $user['nama_lengkap'];
            unset($_SESSION['csrf_token']);
            return ['success' => true];
        }
    }

    return ['success' => false, 'message' => 'Username atau password salah.'];
}