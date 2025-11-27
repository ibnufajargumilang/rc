<?php
define('IS_DEVELOPMENT', true);

if (IS_DEVELOPMENT) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'rekonsistem');

session_start([
    'cookie_httponly' => true,
    'cookie_secure' => isset($_SERVER['HTTPS']),
    'cookie_samesite' => 'Lax'
]);

if (!isset($_SESSION['selected_year'])) {
    $_SESSION['selected_year'] = date('Y');
}

try {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    if ($conn->connect_error) {
        throw new Exception("Koneksi Gagal: " . $conn->connect_error);
    }
    $conn->set_charset("utf8mb4");
} catch (Exception $e) {
    $errorMessage = IS_DEVELOPMENT ? $e->getMessage() : "Terjadi masalah pada koneksi database.";
    die(json_encode(["message" => $errorMessage]));
}