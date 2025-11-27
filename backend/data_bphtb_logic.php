<?php

require_once __DIR__ . '/../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date;

function clearBphtbCache()
{
    if (session_status() === PHP_SESSION_NONE) session_start();
    unset($_SESSION['bphtb_summary_cache']);
    session_write_close();
}

function applyKetFiltersBphtb($base_sql, $ketFilters, &$params, &$types)
{
    if (!empty($ketFilters) && is_array($ketFilters)) {
        $placeholders = implode(',', array_fill(0, count($ketFilters), '?'));
        $base_sql .= " AND keterangan IN ($placeholders)";
        foreach ($ketFilters as $f) {
            $params[] = $f;
            $types .= 's';
        }
    } elseif (!empty($ketFilters) && is_string($ketFilters)) {
        $base_sql .= " AND keterangan = ?";
        $params[] = $ketFilters;
        $types .= 's';
    }
    return $base_sql;
}

function getUniqueKeteranganBphtb($conn, $tahun, $startDate = '', $endDate = '')
{
    $sql = "SELECT DISTINCT keterangan FROM data_bphtb WHERE tahun_impor = ? AND keterangan IS NOT NULL AND keterangan != ''";
    $params = [$tahun];
    $types = 'i';

    if (!empty($startDate) && !empty($endDate)) {
        $sql .= " AND tgl_pembayaran >= ? AND tgl_pembayaran <= ?";
        $params[] = $startDate . ' 00:00:00';
        $params[] = $endDate . ' 23:59:59';
        $types .= 'ss';
    }

    $sql .= " ORDER BY keterangan ASC";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $result = $stmt->get_result();

    $list = [];
    while ($row = $result->fetch_assoc()) {
        $list[] = ['value' => $row['keterangan'], 'text' => $row['keterangan']];
    }
    return $list;
}

function getBphtbAdjustmentData($conn, $tahun, $adjustmentDate, $ketFilters, $timeFilter, $limitAdjustment)
{
    $params = [];
    $types = '';

    $base_sql = "FROM data_bphtb WHERE tahun_impor = ?";
    $params[] = $tahun;
    $types .= 'i';

    $base_sql .= " AND tgl_pembayaran >= ? AND tgl_pembayaran <= ?";
    $params[] = $adjustmentDate . ' 00:00:00';
    $params[] = $adjustmentDate . ' 23:59:59';
    $types .= 'ss';

    $base_sql = applyKetFiltersBphtb($base_sql, $ketFilters, $params, $types);

    $all_day_sql = "SELECT id, tgl_pembayaran, nama_wp, keterangan, pokok, denda, total_bayar " . $base_sql . " ORDER BY tgl_pembayaran ASC";

    $stmt_all = $conn->prepare($all_day_sql);
    if (!empty($params)) {
        $stmt_all->bind_param($types, ...$params);
    }
    $stmt_all->execute();
    $all_data = $stmt_all->get_result()->fetch_all(MYSQLI_ASSOC);

    $data_akhir = [];
    $data_pelimpahan = [];
    foreach ($all_data as $row) {
        $time_str = substr($row['tgl_pembayaran'], 11);
        if ($time_str >= '17:00:01') {
            $data_pelimpahan[] = $row;
        } else {
            $data_akhir[] = $row;
        }
    }

    $final_data = [];
    $canAdjustPlus = false;
    $canAdjustMinus = false;
    $adjustmentMessage = '';
    $adj = (int)$limitAdjustment;
    $count_akhir = count($data_akhir);
    $count_pelimpahan = count($data_pelimpahan);
    $total_data_count = $count_akhir + $count_pelimpahan;

    if ($timeFilter === 'semua') {
        $count_to_show = max(0, $total_data_count + $adj);
        if ($adj > 0) $count_to_show = min($total_data_count, $total_data_count + $adj);
        $final_data = array_slice($all_data, 0, $count_to_show);
        $canAdjustPlus = ($count_to_show < $total_data_count);
        $canAdjustMinus = ($count_to_show > 0);
        $adjustmentMessage = $adj ? "Penyesuaian aktif: $adj" : "Menampilkan semua data.";
    } elseif ($timeFilter === 'akhir') {
        if ($adj >= 0) {
            $count_to_add = min($adj, $count_pelimpahan);
            $data_to_add = array_slice($data_pelimpahan, 0, $count_to_add);
            $final_data = array_merge($data_akhir, $data_to_add);
            $canAdjustPlus = ($count_pelimpahan > $count_to_add);
            $canAdjustMinus = true;
        } else {
            $count_to_show = max(0, $count_akhir + $adj);
            $final_data = array_slice($data_akhir, 0, $count_to_show);
            $canAdjustPlus = true;
            $canAdjustMinus = ($count_to_show > 0);
        }
    } elseif ($timeFilter === 'pelimpahan') {
        if ($adj >= 0) {
            $count_to_add = min($adj, $count_akhir);
            $data_to_add = ($count_to_add > 0) ? array_slice($data_akhir, -$count_to_add) : [];
            $final_data = array_merge($data_to_add, $data_pelimpahan);
            $canAdjustPlus = ($count_akhir > $count_to_add);
            $canAdjustMinus = true;
        } else {
            $count_to_remove = abs($adj);
            $final_data = array_slice($data_pelimpahan, $count_to_remove);
            $canAdjustPlus = true;
            $canAdjustMinus = (count($final_data) > 0);
        }
    }

    $total_pokok = 0.0;
    $total_denda = 0.0;
    $total_pembayaran = 0.0;
    foreach ($final_data as $row) {
        $total_pokok += (float)$row['pokok'];
        $total_denda += (float)$row['denda'];
        $total_pembayaran += (float)$row['total_bayar'];
    }

    return [
        'data' => $final_data,
        'total_pages' => 1,
        'current_page' => 1,
        'total_records' => count($final_data),
        'total_original_records' => $total_data_count,
        'total_pokok' => $total_pokok,
        'total_denda' => $total_denda,
        'total_pembayaran' => $total_pembayaran,
        'canAdjustPlus' => $canAdjustPlus,
        'canAdjustMinus' => $canAdjustMinus,
        'adjustmentMessage' => $adjustmentMessage ?: 'Gunakan +/- untuk menyesuaikan data.'
    ];
}

function getBphtbData($conn, $tahun, $page = 1, $limit = 100, $startDate = '', $endDate = '', $ketFilters = [], $timeFilter = 'semua', $limitAdjustment = 0)
{
    $isAdjustmentMode = (!empty($startDate) && !empty($endDate) && $startDate === $endDate);

    if ($isAdjustmentMode) {
        return getBphtbAdjustmentData($conn, $tahun, $startDate, $ketFilters, $timeFilter, $limitAdjustment);
    }

    if (session_status() === PHP_SESSION_NONE) session_start();

    $cacheKey = md5(serialize([
        'tahun' => $tahun,
        'start' => $startDate,
        'end' => $endDate,
        'ket' => $ketFilters,
        'time' => $timeFilter
    ]));

    $summary_data = null;

    if (isset($_SESSION['bphtb_summary_cache']) && $_SESSION['bphtb_summary_cache']['key'] === $cacheKey) {
        $summary_data = $_SESSION['bphtb_summary_cache']['data'];
    } else {
        $params = [];
        $types = '';
        $base_sql = "FROM data_bphtb WHERE tahun_impor = ?";
        $params[] = $tahun;
        $types .= 'i';

        if (!empty($startDate) && !empty($endDate)) {
            $base_sql .= " AND tgl_pembayaran >= ? AND tgl_pembayaran <= ?";
            $params[] = $startDate . ' 00:00:00';
            $params[] = $endDate . ' 23:59:59';
            $types .= 'ss';
        }

        $base_sql = applyKetFiltersBphtb($base_sql, $ketFilters, $params, $types);

        if ($timeFilter === 'akhir') {
            $base_sql .= " AND TIME(tgl_pembayaran) BETWEEN '00:00:00' AND '17:00:00'";
        } elseif ($timeFilter === 'pelimpahan') {
            $base_sql .= " AND TIME(tgl_pembayaran) BETWEEN '17:00:01' AND '23:59:59'";
        }

        $summary_sql = "SELECT 
                            COUNT(id) as total_records, 
                            SUM(pokok) as total_pokok,
                            SUM(denda) as total_denda,
                            SUM(total_bayar) as total_pembayaran
                        " . $base_sql;

        $stmt_summary = $conn->prepare($summary_sql);
        if (!empty($params)) {
            $stmt_summary->bind_param($types, ...$params);
        }
        $stmt_summary->execute();
        $summary_data = $stmt_summary->get_result()->fetch_assoc();

        $_SESSION['bphtb_summary_cache'] = [
            'key' => $cacheKey,
            'data' => $summary_data,
            'base_sql' => $base_sql,
            'params' => $params,
            'types' => $types
        ];
    }

    $total_records = $summary_data['total_records'] ?? 0;
    $total_pokok = $summary_data['total_pokok'] ?? 0;
    $total_denda = $summary_data['total_denda'] ?? 0;
    $total_pembayaran = $summary_data['total_pembayaran'] ?? 0;

    $limit = (int)$limit;
    $page = (int)$page;
    $total_pages = ceil($total_records / $limit);

    if ($page < 1) $page = 1;
    if ($page > $total_pages && $total_pages > 0) $page = $total_pages;
    $offset = ($page - 1) * $limit;

    $current_base_sql = $_SESSION['bphtb_summary_cache']['base_sql'];
    $current_params = $_SESSION['bphtb_summary_cache']['params'];
    $current_types = $_SESSION['bphtb_summary_cache']['types'];

    $data_sql = "SELECT id, tgl_pembayaran, nama_wp, keterangan, pokok, denda, total_bayar "
        . $current_base_sql . " ORDER BY tgl_pembayaran DESC LIMIT ? OFFSET ?";

    $current_params[] = $limit;
    $current_params[] = $offset;
    $current_types .= 'ii';

    $stmt_data = $conn->prepare($data_sql);
    if (!empty($current_params)) {
        $stmt_data->bind_param($current_types, ...$current_params);
    }
    $stmt_data->execute();
    $result = $stmt_data->get_result();
    $data = $result->fetch_all(MYSQLI_ASSOC);

    session_write_close();

    return [
        'data' => $data,
        'total_pages' => (int)$total_pages,
        'current_page' => (int)$page,
        'total_records' => (int)$total_records,
        'total_original_records' => (int)$total_records,
        'total_pokok' => (float)$total_pokok,
        'total_denda' => (float)$total_denda,
        'total_pembayaran' => (float)$total_pembayaran,
        'canAdjustPlus' => false,
        'canAdjustMinus' => false,
        'adjustmentMessage' => 'Hanya aktif jika 1 tanggal dipilih.'
    ];
}

function deleteBphtbData($conn, $tahun)
{
    $conn->begin_transaction();
    try {
        $stmt = $conn->prepare("DELETE FROM data_bphtb WHERE tahun_impor = ?");
        $stmt->bind_param("i", $tahun);
        $stmt->execute();
        $affected_rows = $stmt->affected_rows;
        $conn->commit();
        clearBphtbCache();
        return ['success' => true, 'message' => "Berhasil menghapus {$affected_rows} baris data BPHTB untuk tahun {$tahun}."];
    } catch (Exception $e) {
        $conn->rollback();
        return ['success' => false, 'message' => 'Gagal menghapus data: ' . $e->getMessage(), 'status' => 500];
    }
}

function updateBphtbImportProgress($processed, $total)
{
    if (session_status() === PHP_SESSION_NONE) session_start();
    $_SESSION['bphtb_import_progress'] = [
        'processed' => $processed,
        'total' => $total,
        'percent' => ($total > 0) ? round(($processed / $total) * 100) : 0
    ];
    session_write_close();
}

function getBphtbImportProgress()
{
    if (session_status() === PHP_SESSION_NONE) session_start();
    $progress = $_SESSION['bphtb_import_progress'] ?? ['processed' => 0, 'total' => 0, 'percent' => 0];
    session_write_close();
    return $progress;
}

function handleBphtbImport($conn, $file, $tahun)
{
    updateBphtbImportProgress(0, 0);
    clearBphtbCache();

    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'message' => 'Gagal mengunggah file.', 'status' => 400];
    }

    try {
        set_time_limit(0);
        ini_set('memory_limit', '-1');

        $reader = IOFactory::createReaderForFile($file['tmp_name']);
        $reader->setReadDataOnly(true);
        $spreadsheet = $reader->load($file['tmp_name']);
        $worksheet = $spreadsheet->getActiveSheet();

        $headerRowIndex = -1;
        $headerMap = [];

        foreach ($worksheet->getRowIterator(1, 100) as $row) {
            $cellIterator = $row->getCellIterator();
            $cellIterator->setIterateOnlyExistingCells(false);
            $rowData = [];
            foreach ($cellIterator as $cell) {
                $rowData[] = trim(strtoupper($cell->getValue() ?? ''));
            }
            if (array_search('NAMA WAJIB PAJAK', $rowData) !== false) {
                $headerRowIndex = $row->getRowIndex();
                $headerMap = array_flip($rowData);
                break;
            }
        }

        if ($headerRowIndex === -1) {
            $spreadsheet->disconnectWorksheets();
            return ['success' => false, 'message' => 'Header "Nama Wajib Pajak" tidak ditemukan.', 'status' => 400];
        }

        $totalRows = max(0, $worksheet->getHighestRow() - $headerRowIndex);
        updateBphtbImportProgress(0, $totalRows);

        $conn->begin_transaction();


        $sql = "INSERT INTO data_bphtb (nama_wp, pokok, denda, total_bayar, keterangan, tgl_pembayaran, tahun_impor) VALUES (?, ?, ?, ?, ?, ?, ?)";

        $batch_size = 500;
        $batch_count = 0;
        $total_processed = 0;
        $total_inserted = 0;
        $params = [];
        $placeholders = [];

        $startRow = $headerRowIndex + 1;
        foreach ($worksheet->getRowIterator($startRow) as $row) {
            $cellIterator = $row->getCellIterator();
            $cellIterator->setIterateOnlyExistingCells(false);
            $rowData = [];
            foreach ($cellIterator as $cell) $rowData[] = $cell->getValue();

            $idxNama = $headerMap['NAMA WAJIB PAJAK'] ?? -1;
            $idxPokok = $headerMap['PEMBAYARAN'] ?? -1;
            $idxDenda = $headerMap['DENDA'] ?? -1;
            $idxKet = $headerMap['KETERANGAN'] ?? -1;
            $idxTgl = $headerMap['TANGGAL PEMBAYARAN'] ?? -1;

            $nama = ($idxNama !== -1) ? trim($rowData[$idxNama] ?? '') : '';
            if (empty($nama) || $nama === 'TOTAL' || $nama === 'GRAND TOTAL') continue;

            $pokok = ($idxPokok !== -1) ? (float)str_replace(['Rp', ',', ' '], '', $rowData[$idxPokok] ?? 0) : 0;
            $denda = ($idxDenda !== -1) ? (float)str_replace(['Rp', ',', ' '], '', $rowData[$idxDenda] ?? 0) : 0;
            $ket = ($idxKet !== -1) ? trim($rowData[$idxKet] ?? '') : '';
            $total = $pokok + $denda;

            $tglRaw = ($idxTgl !== -1) ? $rowData[$idxTgl] : null;
            $tglDb = null;
            if (is_numeric($tglRaw)) {
                $tglDb = Date::excelToDateTimeObject($tglRaw)->format('Y-m-d H:i:s');
            } elseif (!empty($tglRaw)) {
                try {
                    $tglDb = (new DateTime($tglRaw))->format('Y-m-d H:i:s');
                } catch (Exception $e) {
                }
            }

            $params[] = $nama;
            $params[] = $pokok;
            $params[] = $denda;
            $params[] = $total;
            $params[] = $ket;
            $params[] = $tglDb;
            $params[] = $tahun;
            $placeholders[] = '(?,?,?,?,?,?,?)';

            $batch_count++;
            $total_processed++;

            if ($batch_count === $batch_size) {
                $stmt = $conn->prepare("INSERT INTO data_bphtb (nama_wp, pokok, denda, total_bayar, keterangan, tgl_pembayaran, tahun_impor) VALUES " . implode(',', $placeholders));
                $stmt->bind_param(str_repeat('sddsssi', $batch_count), ...$params);
                $stmt->execute();
                $total_inserted += $stmt->affected_rows;

                $batch_count = 0;
                $params = [];
                $placeholders = [];
                updateBphtbImportProgress($total_processed, $totalRows);
            }
        }

        if ($batch_count > 0) {
            $stmt = $conn->prepare("INSERT INTO data_bphtb (nama_wp, pokok, denda, total_bayar, keterangan, tgl_pembayaran, tahun_impor) VALUES " . implode(',', $placeholders));
            $stmt->bind_param(str_repeat('sddsssi', $batch_count), ...$params);
            $stmt->execute();
            $total_inserted += $stmt->affected_rows;
            updateBphtbImportProgress($total_processed, $totalRows);
        }

        $conn->commit();
        $spreadsheet->disconnectWorksheets();
        unset($spreadsheet);

        clearBphtbCache();
        updateBphtbImportProgress($totalRows, $totalRows);

        return ['success' => true, 'message' => "Impor BPHTB selesai. Berhasil: $total_inserted data."];
    } catch (Exception $e) {
        $conn->rollback();
        return ['success' => false, 'message' => 'Gagal: ' . $e->getMessage(), 'status' => 500];
    }
}