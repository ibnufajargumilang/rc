<?php

require_once __DIR__ . '/../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date;

function clearPbbCache()
{
    if (session_status() === PHP_SESSION_NONE) session_start();
    unset($_SESSION['pbb_summary_cache']);
    session_write_close();
}

function getUniqueBankNames($conn, $tahun, $startDate = '', $endDate = '', $timeFilter = 'semua')
{
    $sql = "SELECT DISTINCT bank FROM data_pbb WHERE tahun_impor = ?";
    $params = [$tahun];
    $types = 'i';

    if (!empty($startDate) && !empty($endDate)) {
        $sql .= " AND tgl_pembayaran >= ? AND tgl_pembayaran <= ?";
        $params[] = $startDate . ' 00:00:00';
        $params[] = $endDate . ' 23:59:59';
        $types .= 'ss';
    }

    if ($timeFilter === 'akhir') {
        $sql .= " AND TIME(tgl_pembayaran) BETWEEN '00:00:00' AND '17:00:00'";
    } elseif ($timeFilter === 'pelimpahan') {
        $sql .= " AND TIME(tgl_pembayaran) BETWEEN '17:00:01' AND '23:59:59'";
    }

    $sql .= " ORDER BY bank ASC";

    $stmt = $conn->prepare($sql);
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();

    $banks = [];
    $has_blank = false;

    while ($row = $result->fetch_assoc()) {
        $bank_name = $row['bank'];
        if ($bank_name === null || $bank_name === '') {
            $has_blank = true;
        } else {
            $banks[] = ['value' => $bank_name, 'text' => $bank_name];
        }
    }

    if ($has_blank) {
        array_unshift($banks, ['value' => '__BLANK__', 'text' => '(Bank Kosong)']);
    }

    return $banks;
}

function applyBankFilters($base_sql, $bankFilters, &$params, &$types)
{
    if (!empty($bankFilters)) {
        $non_blank_banks = [];
        $include_blank = false;

        foreach ($bankFilters as $filter) {
            if ($filter === '__BLANK__') {
                $include_blank = true;
            } else {
                $non_blank_banks[] = $filter;
            }
        }

        $bank_sql_parts = [];
        if (!empty($non_blank_banks)) {
            $placeholders = implode(',', array_fill(0, count($non_blank_banks), '?'));
            $bank_sql_parts[] = "bank IN ($placeholders)";
            foreach ($non_blank_banks as $bank_name) {
                $params[] = $bank_name;
                $types .= 's';
            }
        }
        if ($include_blank) {
            $bank_sql_parts[] = "(bank IS NULL OR bank = '')";
        }

        if (!empty($bank_sql_parts)) {
            $base_sql .= " AND (" . implode(' OR ', $bank_sql_parts) . ")";
        }
    }
    return $base_sql;
}

function getPbbAdjustmentData($conn, $tahun, $adjustmentDate, $bankFilters, $timeFilter, $limitAdjustment)
{
    $params = [];
    $types = '';

    $base_sql = "FROM data_pbb WHERE tahun_impor = ?";
    $params[] = $tahun;
    $types .= 'i';

    $base_sql .= " AND tgl_pembayaran >= ? AND tgl_pembayaran <= ?";
    $params[] = $adjustmentDate . ' 00:00:00';
    $params[] = $adjustmentDate . ' 23:59:59';
    $types .= 'ss';

    $base_sql = applyBankFilters($base_sql, $bankFilters, $params, $types);

    $all_day_sql = "SELECT id, tgl_pembayaran, pokok_pembayaran, denda, total_pembayaran, bank " . $base_sql . " ORDER BY tgl_pembayaran ASC";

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

        if ($adj < 0) $adjustmentMessage = "Menyembunyikan " . abs($adj) . " data terbaru.";
        elseif ($adj > 0) $adjustmentMessage = "Menampilkan " . abs($adj) . " data tambahan (dibatalkan).";
        else $adjustmentMessage = "Menampilkan semua " . $total_data_count . " data.";
    } elseif ($timeFilter === 'akhir') {
        if ($adj >= 0) {
            $count_to_add = min($adj, $count_pelimpahan);
            $data_to_add = array_slice($data_pelimpahan, 0, $count_to_add);
            $final_data = array_merge($data_akhir, $data_to_add);
            $canAdjustPlus = ($count_pelimpahan > $count_to_add);
            $canAdjustMinus = true;
            if ($count_to_add > 0) $adjustmentMessage = "Menampilkan $count_to_add data pelimpahan awal.";
        } else {
            $count_to_show = max(0, $count_akhir + $adj);
            $final_data = array_slice($data_akhir, 0, $count_to_show);
            $canAdjustPlus = true;
            $canAdjustMinus = ($count_to_show > 0);
            if ($adj < 0) $adjustmentMessage = "Menyembunyikan " . abs($adj) . " data akhir terbaru.";
        }
    } elseif ($timeFilter === 'pelimpahan') {
        if ($adj >= 0) {
            $count_to_add = min($adj, $count_akhir);
            $data_to_add = ($count_to_add > 0) ? array_slice($data_akhir, -$count_to_add) : [];
            $final_data = array_merge($data_to_add, $data_pelimpahan);
            $canAdjustPlus = ($count_akhir > $count_to_add);
            $canAdjustMinus = true;
            if ($count_to_add > 0) $adjustmentMessage = "Menampilkan $count_to_add data akhir terbaru.";
        } else {
            $count_to_remove = abs($adj);
            $final_data = array_slice($data_pelimpahan, $count_to_remove);
            $canAdjustPlus = true;
            $canAdjustMinus = (count($final_data) > 0);
            if ($adj < 0) $adjustmentMessage = "Menyembunyikan " . abs($adj) . " data pelimpahan awal.";
        }
    }

    $total_pokok = 0.0;
    $total_denda = 0.0;
    $total_pembayaran = 0.0;
    foreach ($final_data as $row) {
        $total_pokok += (float)$row['pokok_pembayaran'];
        $total_denda += (float)$row['denda'];
        $total_pembayaran += (float)$row['total_pembayaran'];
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

function getPbbData($conn, $tahun, $page = 1, $limit = 100, $startDate = '', $endDate = '', $bankFilters = [], $timeFilter = 'semua', $limitAdjustment = 0)
{
    $isAdjustmentMode = (!empty($startDate) && !empty($endDate) && $startDate === $endDate);

    if ($isAdjustmentMode) {
        return getPbbAdjustmentData($conn, $tahun, $startDate, $bankFilters, $timeFilter, $limitAdjustment);
    }

    if (session_status() === PHP_SESSION_NONE) session_start();

    $cacheKey = md5(serialize([
        'tahun' => $tahun,
        'start' => $startDate,
        'end' => $endDate,
        'banks' => $bankFilters,
        'time' => $timeFilter
    ]));

    $summary_data = null;

    if (
        isset($_SESSION['pbb_summary_cache']) &&
        $_SESSION['pbb_summary_cache']['key'] === $cacheKey
    ) {

        $summary_data = $_SESSION['pbb_summary_cache']['data'];
    } else {

        $params = [];
        $types = '';
        $base_sql = "FROM data_pbb WHERE tahun_impor = ?";
        $params[] = $tahun;
        $types .= 'i';

        if (!empty($startDate) && !empty($endDate)) {
            $base_sql .= " AND tgl_pembayaran >= ? AND tgl_pembayaran <= ?";
            $params[] = $startDate . ' 00:00:00';
            $params[] = $endDate . ' 23:59:59';
            $types .= 'ss';
        }

        if ($timeFilter === 'akhir') {
            $base_sql .= " AND TIME(tgl_pembayaran) BETWEEN '00:00:00' AND '17:00:00'";
        } elseif ($timeFilter === 'pelimpahan') {
            $base_sql .= " AND TIME(tgl_pembayaran) BETWEEN '17:00:01' AND '23:59:59'";
        }

        $base_sql = applyBankFilters($base_sql, $bankFilters, $params, $types);

        $summary_sql = "SELECT 
                            COUNT(id) as total_records, 
                            SUM(pokok_pembayaran) as total_pokok,
                            SUM(denda) as total_denda,
                            SUM(total_pembayaran) as total_pembayaran
                        " . $base_sql;

        $stmt_summary = $conn->prepare($summary_sql);
        if (!empty($params)) {
            $stmt_summary->bind_param($types, ...$params);
        }
        $stmt_summary->execute();
        $summary_data = $stmt_summary->get_result()->fetch_assoc();

        $_SESSION['pbb_summary_cache'] = [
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

    $current_base_sql = $_SESSION['pbb_summary_cache']['base_sql'];
    $current_params = $_SESSION['pbb_summary_cache']['params'];
    $current_types = $_SESSION['pbb_summary_cache']['types'];

    $data_sql = "SELECT id, tgl_pembayaran, pokok_pembayaran, denda, total_pembayaran, bank "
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

function deletePbbData($conn, $tahun)
{
    $conn->begin_transaction();
    try {
        $stmt = $conn->prepare("DELETE FROM data_pbb WHERE tahun_impor = ?");
        $stmt->bind_param("i", $tahun);
        $stmt->execute();
        $affected_rows = $stmt->affected_rows;
        $conn->commit();

        clearPbbCache();

        return ['success' => true, 'message' => "Berhasil menghapus {$affected_rows} baris data PBB untuk tahun {$tahun}."];
    } catch (Exception $e) {
        $conn->rollback();
        return ['success' => false, 'message' => 'Gagal menghapus data: ' . $e->getMessage(), 'status' => 500];
    }
}

function updateImportProgress($processed, $total)
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $_SESSION['pbb_import_progress'] = [
        'processed' => $processed,
        'total' => $total,
        'percent' => ($total > 0) ? round(($processed / $total) * 100) : 0
    ];
    session_write_close();
}

function getPbbImportProgress()
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $progress = $_SESSION['pbb_import_progress'] ?? ['processed' => 0, 'total' => 0, 'percent' => 0];
    session_write_close();
    return $progress;
}

function handlePbbImport($conn, $file, $tahun)
{
    updateImportProgress(0, 0);
    clearPbbCache();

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

            $key = array_search('NAMA WP', $rowData);
            if ($key !== false) {
                $headerRowIndex = $row->getRowIndex();
                $headerMap = array_flip($rowData);
                break;
            }
        }

        if ($headerRowIndex === -1) {
            $spreadsheet->disconnectWorksheets();
            return ['success' => false, 'message' => 'Header "NAMA WP" tidak ditemukan.', 'status' => 400];
        }

        $required_columns = ['NOP', 'NAMA WP', 'TAHUN PAJAK', 'POKOK PEMBAYARAN', 'DENDA', 'TOTAL', 'TANGGAL PEMBAYARAN', 'BANK'];
        $missing_cols = [];
        foreach ($required_columns as $col) {
            if (!isset($headerMap[$col])) {
                $missing_cols[] = $col;
            }
        }

        if (!empty($missing_cols)) {
            $spreadsheet->disconnectWorksheets();
            return ['success' => false, 'message' => "Kolom berikut tidak ditemukan: " . implode(', ', $missing_cols), 'status' => 400];
        }

        $highestRow = $worksheet->getHighestRow();
        $totalRows = max(0, $highestRow - $headerRowIndex);
        updateImportProgress(0, $totalRows);

        $conn->begin_transaction();

        $sql = "INSERT IGNORE INTO data_pbb (
            nop, no_ktp, nama_wp, alamat_wp, kecamatan_op, kelurahan_op, rt_op, rw_op, alamat_op,
            luas_bumi, njop_bumi, luas_bangunan, njop_bangunan, tahun_pajak, tgl_jatuh_tempo,
            pokok_ketetapan, pengurangan_pokok, pokok_pembayaran, pengurangan_denda, denda, total_pembayaran,
            cicilan_ke, status_pembayaran, tgl_pembayaran, tgl_pelimpahan, bank, mitra_bank,
            petugas_pembayaran, kode_bayar_individu, kode_bayar_kolektif, va, qris, payment_user_id,
            tahun_impor
        ) VALUES ";

        $col_types = [
            'NOP' => 's',
            'NO KTP' => 's',
            'NAMA WP' => 's',
            'ALAMAT WP' => 's',
            'KECAMATAN OP' => 's',
            'DESA/KELURAHAN OP' => 's',
            'RT OP' => 's',
            'RW OP' => 's',
            'ALAMAT OP' => 's',
            'LUAS BUMI' => 'i',
            'NJOP BUMI' => 'i',
            'LUAS BANGUNAN' => 'i',
            'NJOP BANGUNAN' => 'i',
            'TAHUN PAJAK' => 's',
            'TANGGAL JATUH TEMPO' => 's',
            'POKOK KETETAPAN' => 'd',
            'PENGURANGAN POKOK' => 'd',
            'POKOK PEMBAYARAN' => 'd',
            'PENGURANGAN DENDA' => 'd',
            'DENDA' => 'd',
            'TOTAL' => 'd',
            'CICILAN KE' => 's',
            'STATUS' => 's',
            'TANGGAL PEMBAYARAN' => 's',
            'TANGGAL PELIMPAHAN' => 's',
            'BANK' => 's',
            'MITRA BANK' => 's',
            'PETUGAS PEMBAYARAN' => 's',
            'KODE BAYAR INDIVIDU' => 's',
            'KODE BAYAR KOLEKTIF' => 's',
            'VA' => 's',
            'QRIS' => 's',
            'PAYMENT USER ID' => 's'
        ];

        $sql_cols = array_keys($col_types);
        $sql_types = implode('', array_values($col_types)) . 'i';

        $batch_size = 500;
        $batch_count = 0;
        $total_processed_counter = 0;
        $total_inserted = 0;
        $params = [];
        $query_placeholders = [];

        $startRow = $headerRowIndex + 1;
        $rowIterator = $worksheet->getRowIterator($startRow);

        foreach ($rowIterator as $row) {
            $cellIterator = $row->getCellIterator();
            $cellIterator->setIterateOnlyExistingCells(false);

            $rowData = [];
            foreach ($cellIterator as $cell) {
                $rowData[] = trim(strtoupper($cell->getValue() ?? ''));
            }

            $nop_idx = $headerMap['NOP'] ?? -1;
            if ($nop_idx !== -1 && isset($rowData[$nop_idx])) {
                $check = trim(strtoupper((string)$rowData[$nop_idx]));
                if (empty($check) || str_contains($check, 'TOTAL') || str_contains($check, 'GRAND')) continue;
            } else {
                continue;
            }

            $row_params = [];
            $validRow = true;

            foreach ($sql_cols as $col_name) {
                $col_index = $headerMap[$col_name] ?? -1;
                $value = ($col_index !== -1) ? ($rowData[$col_index] ?? null) : null;

                if ($col_name === 'TANGGAL JATUH TEMPO' || $col_name === 'TANGGAL PEMBAYARAN') {
                    if (is_numeric($value) && $value > 0) {
                        try {
                            $value = Date::excelToDateTimeObject($value)->format('Y-m-d H:i:s');
                        } catch (Exception $e) {
                            $value = null;
                        }
                    } else if (!empty($value)) {
                        try {
                            $value = (new DateTime($value))->format('Y-m-d H:i:s');
                        } catch (Exception $e) {
                            $value = null;
                        }
                    } else {
                        $value = null;
                    }

                    if ($col_name === 'TANGGAL PEMBAYARAN' && $value === null) {
                        $validRow = false;
                        break;
                    }
                } else if ($col_types[$col_name] === 'd' || $col_types[$col_name] === 'i') {
                    $value = preg_replace('/[^\d.-]/', '', $value ?? '0');
                    $value = (is_numeric($value)) ? $value : 0;
                } else {
                    $value = ($value !== null) ? (string)$value : null;
                }
                $row_params[] = $value;
            }

            if (!$validRow) continue;

            $row_params[] = $tahun;
            $params = array_merge($params, $row_params);
            $query_placeholders[] = '(?' . str_repeat(',?', 33) . ')';
            $batch_count++;
            $total_processed_counter++;

            if ($batch_count === $batch_size) {
                $batch_sql = $sql . implode(',', $query_placeholders);
                $stmt = $conn->prepare($batch_sql);
                $stmt->bind_param(str_repeat($sql_types, $batch_count), ...$params);
                $stmt->execute();

                $total_inserted += $stmt->affected_rows;

                $batch_count = 0;
                $params = [];
                $query_placeholders = [];

                updateImportProgress($total_processed_counter, $totalRows);
            }
        }

        if ($batch_count > 0) {
            $batch_sql = $sql . implode(',', $query_placeholders);
            $stmt = $conn->prepare($batch_sql);
            $stmt->bind_param(str_repeat($sql_types, $batch_count), ...$params);
            $stmt->execute();
            $total_inserted += $stmt->affected_rows;
            updateImportProgress($total_processed_counter, $totalRows);
        }

        $conn->commit();
        $spreadsheet->disconnectWorksheets();
        unset($spreadsheet);
        unset($reader);

        clearPbbCache();

        updateImportProgress($totalRows, $totalRows);

        $duplicates = $total_processed_counter - $total_inserted;

        return [
            'success' => true,
            'message' => "Impor selesai. Ditemukan: {$total_processed_counter}. Berhasil: {$total_inserted}. Duplikat/Ditolak: {$duplicates}."
        ];
    } catch (Exception $e) {
        $conn->rollback();
        return ['success' => false, 'message' => 'Terjadi kesalahan saat impor: ' . $e->getMessage(), 'status' => 500];
    }
}