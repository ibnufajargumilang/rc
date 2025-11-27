<?php
require_once __DIR__ . '/../backend/config.php';
require_once __DIR__ . '/../backend/functions.php';

$action = $_GET['action'] ?? '';

if ($action === 'login' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once __DIR__ . '/../backend/auth_logic.php';

    header('Content-Type: application/json');
    $data = json_decode(file_get_contents('php://input'), true);
    $response = handle_login($conn, $data);

    if (isset($response['status'])) {
        http_response_code($response['status']);
    }
    echo json_encode($response);
} elseif ($action === 'logout') {
    $_SESSION = array();
    session_destroy();
    redirect('index.php?page=login');
} else {
    http_response_code(404);
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Aksi tidak valid.']);
}

$conn->close();