<?php
require_once __DIR__ . '/../backend/config.php';

$new_code = substr(str_shuffle("0123456789"), 0, 6);

$_SESSION['captcha_code'] = $new_code;

header('Content-Type: application/json');
echo json_encode(['code' => $new_code]);