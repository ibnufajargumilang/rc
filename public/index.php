<?php
require_once __DIR__ . '/../backend/config.php';
require_once __DIR__ . '/../backend/functions.php';

$page = $_GET['page'] ?? 'dashboard';

if (!is_logged_in() && $page !== 'login') {
    redirect('index.php?page=login');
}

if (is_logged_in() && $page === 'login') {
    redirect('index.php?page=dashboard');
}

$allowed_pages = [
    'login',
    'dashboard',
    'rekening',
    'skpd',
    'anggaran',
    'rekonsiliasi',
    'lra',
    'pivot',
    'pivot_detail',
    'analisis_skpd',
    'analisis_pajak',
    'data_pbb',
    'data_bphtb',
    'data_pjdl',
    'data_retribusi'
];
$page_path = __DIR__ . "/../pages/{$page}.php";

if (in_array($page, $allowed_pages) && file_exists($page_path)) {
    if ($page === 'login') {
        include $page_path;
    } else {
        $page_content = $page_path;

        switch ($page) {
            case 'dashboard':
                $pageTitle = 'Dashboard';
                break;
            case 'rekening':
                $pageTitle = 'Manajemen Rekening';
                break;
            case 'skpd':
                $pageTitle = 'Manajemen Data SKPD';
                break;
            case 'anggaran':
                $pageTitle = 'Pengelolaan Anggaran';
                break;
            case 'rekonsiliasi':
                $pageTitle = 'Rekonsiliasi';
                break;
            case 'lra':
                $pageTitle = 'Laporan Realisasi Anggaran';
                break;
            case 'pivot':
                $pageTitle = 'Laporan Pivot';
                break;
            case 'pivot_detail':
                $pageTitle = 'Detail Laporan Pivot';
                break;
            case 'analisis_skpd':
                $pageTitle = 'Analisis Pendapatan SKPD';
                break;
            case 'analisis_pajak':
                $pageTitle = 'Analisis Jenis Pajak';
                break;

            case 'data_pbb':
                $pageTitle = 'Data Pajak PBB';
                break;
            case 'data_bphtb':
                $pageTitle = 'Data Pajak BPHTB';
                break;
            case 'data_pjdl':
                $pageTitle = 'Data Pajak PJDL';
                break;
            case 'data_retribusi':
                $pageTitle = 'Data Retribusi';
                break;

            default:
                $pageTitle = 'Sistem Rekonsiliasi';
        }

        include __DIR__ . '/../pages/layout.php';
    }
} else {
    http_response_code(404);
    echo "<h1>404 - Halaman Tidak Ditemukan</h1>";
}

if (isset($conn)) {
    $conn->close();
}