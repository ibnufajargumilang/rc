<?php
require_once __DIR__ . '/../backend/config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['selected_year'])) {
    $year = filter_var($_POST['selected_year'], FILTER_VALIDATE_INT, [
        'options' => [
            'min_range' => 2000,
            'max_range' => 2100
        ]
    ]);

    if ($year) {
        $_SESSION['selected_year'] = $year;
    }
}

$previous_page = $_SERVER['HTTP_REFERER'] ?? 'index.php?page=dashboard';

header("Location: " . $previous_page);
exit;