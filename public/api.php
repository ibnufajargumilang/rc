<?php
ob_start();

require_once __DIR__ . '/../backend/config.php';
require_once __DIR__ . '/../backend/functions.php';

$response = [];
$http_status = 200;

try {
    header('Content-Type: application/json');
    if (!is_logged_in()) {
        $http_status = 401;
        throw new Exception("Akses ditolak. Silakan login terlebih dahulu.");
    }

    $method = $_SERVER['REQUEST_METHOD'];
    $module = $_GET['module'] ?? '';
    $tahun = (int)($_SESSION['selected_year'] ?? date('Y'));

    if ($module === 'dashboard' && $method === 'GET') {
        require_once __DIR__ . '/../backend/api_logic.php';
        $kode_induk = $_GET['induk'] ?? null;
        $response = getDashboardSummary($conn, $tahun, $kode_induk);
    } elseif ($module === 'rekening') {
        require_once __DIR__ . '/../backend/api_logic.php';
        $input = json_decode(file_get_contents('php://input'), true);
        switch ($method) {
            case 'GET':
                $response = getRekeningData($conn, $tahun);
                break;
            case 'POST':
                $response = saveRekeningData($conn, $input);
                if (isset($response['status'])) $http_status = $response['status'];
                break;
            default:
                $http_status = 405;
                throw new Exception('Metode tidak didukung.');
                break;
        }
    } elseif ($module === 'postable_rekening') {
        require_once __DIR__ . '/../backend/api_logic.php';
        if ($method === 'GET') {
            $response = getPostableRekening($conn);
        } else {
            $http_status = 405;
            throw new Exception('Metode tidak didukung.');
        }
    } elseif ($module === 'impor') {
        require_once __DIR__ . '/../backend/impor_logic.php';
        switch ($method) {
            case 'GET':
                $response = getImportHistory($conn);
                break;
            case 'POST':
                if (isset($_FILES['import_file'])) {
                    $response = handleAnggaranImport($conn, $_FILES['import_file']);
                } else {
                    $http_status = 400;
                    throw new Exception('Tidak ada file yang diunggah.');
                }
                if (isset($response['status'])) $http_status = $response['status'];
                break;
            default:
                $http_status = 405;
                throw new Exception('Metode tidak didukung.');
                break;
        }
    } elseif ($module === 'anggaran') {
        require_once __DIR__ . '/../backend/anggaran_logic.php';

        $input = json_decode(file_get_contents('php://input'), true);
        switch ($method) {
            case 'GET':
                $response = getAnggaranData($conn, $tahun);
                break;
            case 'POST':
                if (isset($input['action']) && $input['action'] === 'reset') {
                    $response = resetAnggaranData($conn, $tahun);
                } else {
                    $response = saveAnggaranData($conn, $input, $tahun);
                }
                if (isset($response['status'])) $http_status = $response['status'];
                break;
            default:
                $http_status = 405;
                throw new Exception('Metode tidak didukung.');
                break;
        }
    } elseif ($module === 'rekon') {
        require_once __DIR__ . '/../backend/rekon_logic.php';
        switch ($method) {
            case 'GET':
                if (isset($_GET['action']) && $_GET['action'] === 'delete') {
                    $response = deleteRekonData($conn, $tahun);
                } else {
                    $page = (int)($_GET['page'] ?? 1);
                    $search = $_GET['search'] ?? '';
                    $filters = json_decode($_GET['filters'] ?? '{}', true);
                    $response = getRekonData($conn, $tahun, $page, 100, $search, $filters);
                }
                break;
            case 'POST':
                if (isset($_FILES['import_rc_file'])) {
                    $response = handleRekonImport($conn, $_FILES['import_rc_file']);
                } else {
                    $http_status = 400;
                    throw new Exception('Aksi tidak valid atau tidak ada file yang diunggah.');
                }
                if (isset($response['status'])) $http_status = $response['status'];
                break;
            default:
                $http_status = 405;
                throw new Exception('Metode tidak didukung.');
                break;
        }
    } elseif ($module === 'rekon_split') {
        require_once __DIR__ . '/../backend/rekon_logic.php';
        $input = json_decode(file_get_contents('php://input'), true);
        switch ($method) {
            case 'GET':
                $id_rekon = (int)($_GET['id_rekon_data'] ?? 0);
                $response = getSplitDetails($conn, $id_rekon);
                break;
            case 'POST':
                $response = saveSplitDetails($conn, $input);
                if (isset($response['status'])) $http_status = $response['status'];
                break;
            default:
                $http_status = 405;
                throw new Exception('Metode tidak didukung.');
                break;
        }
    } elseif ($module === 'rekon_bulk_split') {
        require_once __DIR__ . '/../backend/rekon_logic.php';
        if ($method === 'POST') {
            $input = json_decode(file_get_contents('php://input'), true);
            $response = saveBulkSplitDetails($conn, $input);
            if (isset($response['status'])) $http_status = $response['status'];
        } else {
            $http_status = 405;
            throw new Exception('Metode tidak didukung.');
        }
    } elseif ($module === 'lra') {
        require_once __DIR__ . '/../backend/lra_logic.php';
        switch ($method) {
            case 'GET':
                if (isset($_GET['action']) && $_GET['action'] === 'get_penyesuaian') {
                    $response = getPenyesuaianData($conn, $tahun);
                } else {
                    $parent = $_GET['parent'] ?? null;
                    $response = getLRADataNew($conn, $tahun, $parent);
                }
                break;
            case 'POST':
                $input = json_decode(file_get_contents('php://input'), true);
                $response = saveLraPenyesuaian($conn, $input, $tahun);
                if (isset($response['status'])) $http_status = $response['status'];
                break;
            default:
                $http_status = 405;
                throw new Exception('Metode tidak didukung.');
                break;
        }
    } elseif ($module === 'pivot') {
        require_once __DIR__ . '/../backend/pivot_logic.php';
        if ($method === 'GET') {
            $filters = json_decode($_GET['filters'] ?? '{}', true);
            $response = getPivotData($conn, $tahun, $filters);
        } else {
            $http_status = 405;
            throw new Exception('Metode tidak didukung.');
        }
    } elseif ($module === 'pivot_detail') {
        require_once __DIR__ . '/../backend/pivot_logic.php';
        if ($method === 'GET') {
            $filters = json_decode($_GET['filters'] ?? '{}', true);
            $response = getPivotDetailData($conn, $tahun, $filters);
        } else {
            $http_status = 405;
            throw new Exception('Metode tidak didukung.');
        }
    } elseif ($module === 'analisis_skpd') {
        require_once __DIR__ . '/../backend/analisis_skpd_logic.php';
        if ($method === 'GET') {
            $groupBy = $_GET['groupBy'] ?? 'bulanan';
            $startDate = $_GET['startDate'] ?? null;
            $endDate = $_GET['endDate'] ?? null;
            $skpd_id = $_GET['skpd_id'] ?? '';
            $response = getAnalisisSkpdData($conn, $tahun, $groupBy, $startDate, $endDate, $skpd_id);
        } else {
            $http_status = 405;
            throw new Exception('Metode tidak didukung.');
        }
    } elseif ($module === 'analisis_pajak') {
        require_once __DIR__ . '/../backend/analisis_pajak_logic.php';
        if ($method === 'GET') {
            $groupBy = $_GET['groupBy'] ?? 'bulanan';
            $startDate = $_GET['startDate'] ?? null;
            $endDate = $_GET['endDate'] ?? null;
            $pajak_id = $_GET['pajak_id'] ?? '';
            $response = getAnalisisPajakData($conn, $tahun, $groupBy, $startDate, $endDate, $pajak_id);
        } else {
            $http_status = 405;
            throw new Exception('Metode tidak didukung.');
        }
    } elseif ($module === 'jenis_pendapatan') {
        require_once __DIR__ . '/../backend/api_logic.php';
        if ($method === 'GET') {
            $response = getJenisPendapatan($conn, $tahun);
        } else {
            $http_status = 405;
            throw new Exception('Metode tidak didukung.');
        }
    } elseif ($module === 'skpd') {
        require_once __DIR__ . '/../backend/skpd_logic.php';
        $input = json_decode(file_get_contents('php://input'), true);
        switch ($method) {
            case 'GET':
                $response = getSkpdData($conn);
                break;
            case 'POST':
                $response = saveSkpdData($conn, $input);
                if (isset($response['status'])) $http_status = $response['status'];
                break;
            case 'DELETE':
                $response = deleteSkpdData($conn, $input);
                if (isset($response['status'])) $http_status = $response['status'];
                break;
            default:
                $http_status = 405;
                throw new Exception('Metode tidak didukung.');
                break;
        }
    } elseif ($module === 'data_pbb') {
        require_once __DIR__ . '/../backend/data_pbb_logic.php';

        if (isset($_GET['action']) && $_GET['action'] === 'check_progress') {
            $response = getPbbImportProgress();
        } else {
            switch ($method) {
                case 'GET':
                    $page = (int)($_GET['page'] ?? 1);
                    $startDate = $_GET['startDate'] ?? '';
                    $endDate = $_GET['endDate'] ?? '';
                    $bankFilters = json_decode($_GET['bankFilters'] ?? '[]', true);
                    $timeFilter = $_GET['timeFilter'] ?? 'semua';
                    $limitAdjustment = (int)($_GET['limitAdjustment'] ?? 0);

                    $response = getPbbData($conn, $tahun, $page, 100, $startDate, $endDate, $bankFilters, $timeFilter, $limitAdjustment);
                    break;
                case 'POST':
                    if (isset($_FILES['import_pbb_file'])) {
                        $response = handlePbbImport($conn, $_FILES['import_pbb_file'], $tahun);
                    } else {
                        $http_status = 400;
                        throw new Exception('Aksi tidak valid atau tidak ada file yang diunggah.');
                    }
                    if (isset($response['status'])) $http_status = $response['status'];
                    break;
                case 'DELETE':
                    $response = deletePbbData($conn, $tahun);
                    if (isset($response['status'])) $http_status = $response['status'];
                    break;
                default:
                    $http_status = 405;
                    throw new Exception('Metode tidak didukung.');
                    break;
            }
        }
    } elseif ($module === 'pbb_banks') {
        require_once __DIR__ . '/../backend/data_pbb_logic.php';
        if ($method === 'GET') {
            $startDate = $_GET['startDate'] ?? '';
            $endDate = $_GET['endDate'] ?? '';
            $timeFilter = $_GET['timeFilter'] ?? 'semua';
            $response = getUniqueBankNames($conn, $tahun, $startDate, $endDate, $timeFilter);
        } else {
            $http_status = 405;
            throw new Exception('Metode tidak didukung.');
        }
    } elseif ($module === 'data_pjdl') {
        require_once __DIR__ . '/../backend/data_pjdl_logic.php';

        if (isset($_GET['action']) && $_GET['action'] === 'check_progress') {
            $response = getPjdlImportProgress();
        } else {
            switch ($method) {
                case 'GET':
                    $page = (int)($_GET['page'] ?? 1);
                    $startDate = $_GET['startDate'] ?? '';
                    $endDate = $_GET['endDate'] ?? '';
                    $bankFilters = json_decode($_GET['bankFilters'] ?? '[]', true);
                    $jenisFilter = $_GET['jenisFilter'] ?? '';
                    $uraianFilter = $_GET['uraianFilter'] ?? '';
                    $timeFilter = $_GET['timeFilter'] ?? 'semua';
                    $limitAdjustment = (int)($_GET['limitAdjustment'] ?? 0);

                    $response = getPjdlData($conn, $tahun, $page, 100, $startDate, $endDate, $bankFilters, $jenisFilter, $uraianFilter, $timeFilter, $limitAdjustment);
                    break;
                case 'POST':
                    if (isset($_FILES['import_pjdl_file'])) {
                        $response = handlePjdlImport($conn, $_FILES['import_pjdl_file'], $tahun);
                    } else {
                        $http_status = 400;
                        throw new Exception('Aksi tidak valid atau tidak ada file yang diunggah.');
                    }
                    if (isset($response['status'])) $http_status = $response['status'];
                    break;
                case 'DELETE':
                    $response = deletePjdlData($conn, $tahun);
                    if (isset($response['status'])) $http_status = $response['status'];
                    break;
                default:
                    $http_status = 405;
                    throw new Exception('Metode tidak didukung.');
                    break;
            }
        }
    } elseif ($module === 'pjdl_banks') {
        require_once __DIR__ . '/../backend/data_pjdl_logic.php';
        if ($method === 'GET') {
            $startDate = $_GET['startDate'] ?? '';
            $endDate = $_GET['endDate'] ?? '';
            $timeFilter = $_GET['timeFilter'] ?? 'semua';
            $response = getUniqueBankNamesPjdl($conn, $tahun, $startDate, $endDate, $timeFilter);
        } else {
            $http_status = 405;
            throw new Exception('Metode tidak didukung.');
        }
    } elseif ($module === 'pjdl_jenis') {
        require_once __DIR__ . '/../backend/data_pjdl_logic.php';
        if ($method === 'GET') {
            $startDate = $_GET['startDate'] ?? '';
            $endDate = $_GET['endDate'] ?? '';
            $bankFilters = json_decode($_GET['bankFilters'] ?? '[]', true);
            $response = getUniqueJenisPajak($conn, $tahun, $startDate, $endDate, $bankFilters);
        } else {
            $http_status = 405;
            throw new Exception('Metode tidak didukung.');
        }
    } elseif ($module === 'pjdl_uraian') {
        require_once __DIR__ . '/../backend/data_pjdl_logic.php';
        if ($method === 'GET') {
            $startDate = $_GET['startDate'] ?? '';
            $endDate = $_GET['endDate'] ?? '';
            $jenisFilter = $_GET['jenisFilter'] ?? '';
            $bankFilters = json_decode($_GET['bankFilters'] ?? '[]', true);
            $response = getUniqueUraianPajak($conn, $tahun, $startDate, $endDate, $jenisFilter, $bankFilters);
        } else {
            $http_status = 405;
            throw new Exception('Metode tidak didukung.');
        }
    } elseif ($module === 'data_bphtb') {
        require_once __DIR__ . '/../backend/data_bphtb_logic.php';

        if (isset($_GET['action']) && $_GET['action'] === 'check_progress') {
            $response = getBphtbImportProgress();
        } else {
            switch ($method) {
                case 'GET':
                    $page = (int)($_GET['page'] ?? 1);
                    $startDate = $_GET['startDate'] ?? '';
                    $endDate = $_GET['endDate'] ?? '';

                    $ketFilters = json_decode($_GET['ketFilters'] ?? '[]', true);

                    $timeFilter = $_GET['timeFilter'] ?? 'semua';
                    $limitAdjustment = (int)($_GET['limitAdjustment'] ?? 0);

                    $response = getBphtbData($conn, $tahun, $page, 100, $startDate, $endDate, $ketFilters, $timeFilter, $limitAdjustment);
                    break;
                case 'POST':
                    if (isset($_FILES['import_bphtb_file'])) {
                        $response = handleBphtbImport($conn, $_FILES['import_bphtb_file'], $tahun);
                    } else {
                        $http_status = 400;
                        throw new Exception('Aksi tidak valid atau tidak ada file yang diunggah.');
                    }
                    if (isset($response['status'])) $http_status = $response['status'];
                    break;
                case 'DELETE':
                    $response = deleteBphtbData($conn, $tahun);
                    if (isset($response['status'])) $http_status = $response['status'];
                    break;
                default:
                    $http_status = 405;
                    throw new Exception('Metode tidak didukung.');
                    break;
            }
        }
    } elseif ($module === 'bphtb_keterangan') {
        require_once __DIR__ . '/../backend/data_bphtb_logic.php';
        if ($method === 'GET') {
            $startDate = $_GET['startDate'] ?? '';
            $endDate = $_GET['endDate'] ?? '';
            $response = getUniqueKeteranganBphtb($conn, $tahun, $startDate, $endDate);
        } else {
            $http_status = 405;
            throw new Exception('Metode tidak didukung.');
        }
    } else {
        $http_status = 404;
        throw new Exception('Modul tidak ditemukan.');
    }
} catch (Exception $e) {
    if ($http_status === 200) {
        $http_status = 500;
    }
    if (empty($response)) {
        $response = ['success' => false, 'message' => $e->getMessage()];
    }
} finally {
    $output = ob_get_clean();

    if (IS_DEVELOPMENT && !empty($output)) {
        if (!headers_sent()) {
            if ($http_status === 200 && !empty($output)) {
                $http_status = 500;
                $response = [
                    'success' => false,
                    'message' => 'Terjadi output tidak terduga di server (PHP Warning/Notice).',
                    'debug_output' => $output,
                    'original_response' => $response
                ];
            }
        }
    }

    if (!headers_sent()) {
        http_response_code($http_status);
        echo json_encode($response);
    }

    if (isset($conn)) {
        $conn->close();
    }
}