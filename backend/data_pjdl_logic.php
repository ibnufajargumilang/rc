<?php

require_once __DIR__ . '/../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date;

function clearPjdlCache()
{
    if (session_status() === PHP_SESSION_NONE) session_start();
    unset($_SESSION['pjdl_summary_cache']);
    session_write_close();
}

function getUniqueBankNamesPjdl($conn, $tahun, $startDate = '', $endDate = '', $timeFilter = 'semua')
{
    $sql = "SELECT DISTINCT tempat_bayar as bank FROM data_pjdl WHERE tahun_impor = ?";
    $params = [$tahun];
    $types = 'i';

    if (!empty($startDate) && !empty($endDate)) {
        $sql .= " AND tgl_bayar >= ? AND tgl_bayar <= ?";
        $params[] = $startDate . ' 00:00:00';
        $params[] = $endDate . ' 23:59:59';
        $types .= 'ss';
    }

    if ($timeFilter === 'akhir') {
        $sql .= " AND TIME(tgl_bayar) BETWEEN '00:00:00' AND '17:00:00'";
    } elseif ($timeFilter === 'pelimpahan') {
        $sql .= " AND TIME(tgl_bayar) BETWEEN '17:00:01' AND '23:59:59'";
    }

    $sql .= " ORDER BY tempat_bayar ASC";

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
        array_unshift($banks, ['value' => '__BLANK__', 'text' => '(Tempat Bayar Kosong)']);
    }

    return $banks;
}

function getUniqueJenisPajak($conn, $tahun, $startDate = '', $endDate = '', $bankFilters = [])
{
    $sql = "SELECT DISTINCT jenis_pajak FROM data_pjdl WHERE tahun_impor = ? AND jenis_pajak IS NOT NULL AND jenis_pajak != ''";

    $params = [$tahun];
    $types = 'i';

    if (!empty($startDate) && !empty($endDate)) {
        $sql .= " AND tgl_bayar >= ? AND tgl_bayar <= ?";
        $params[] = $startDate . ' 00:00:00';
        $params[] = $endDate . ' 23:59:59';
        $types .= 'ss';
    }

    $sql = applyBankFiltersPjdl($sql, $bankFilters, $params, $types);

    $sql .= " ORDER BY jenis_pajak ASC";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $result = $stmt->get_result();

    $uniqueMap = [];
    while ($row = $result->fetch_assoc()) {
        $raw = $row['jenis_pajak'];
        $clean = str_replace(' (NonReg)', '', $raw);
        $clean = trim($clean);
        $uniqueMap[$clean] = $clean;
    }

    $list = [];
    foreach ($uniqueMap as $val) {
        $list[] = ['value' => $val, 'text' => $val];
    }
    usort($list, fn($a, $b) => strcmp($a['text'], $b['text']));

    return $list;
}

function getUniqueUraianPajak($conn, $tahun, $startDate = '', $endDate = '', $jenisFilter = '', $bankFilters = [])
{
    $sql = "SELECT DISTINCT uraian_pajak FROM data_pjdl WHERE tahun_impor = ? AND uraian_pajak IS NOT NULL AND uraian_pajak != ''";

    $params = [$tahun];
    $types = 'i';

    if (!empty($startDate) && !empty($endDate)) {
        $sql .= " AND tgl_bayar >= ? AND tgl_bayar <= ?";
        $params[] = $startDate . ' 00:00:00';
        $params[] = $endDate . ' 23:59:59';
        $types .= 'ss';
    }

    if (!empty($jenisFilter)) {
        $sql .= " AND (jenis_pajak = ? OR jenis_pajak = CONCAT(?, ' (NonReg)'))";
        $params[] = $jenisFilter;
        $params[] = $jenisFilter;
        $types .= 'ss';
    }

    $sql = applyBankFiltersPjdl($sql, $bankFilters, $params, $types);

    $sql .= " ORDER BY uraian_pajak ASC";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $result = $stmt->get_result();

    $list = [];
    while ($row = $result->fetch_assoc()) {
        $val = $row['uraian_pajak'];
        $text = str_replace(' - ', '-', $val);
        $list[] = ['value' => $val, 'text' => $text];
    }
    return $list;
}

function applyBankFiltersPjdl($base_sql, $bankFilters, &$params, &$types)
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
            $bank_sql_parts[] = "tempat_bayar IN ($placeholders)";
            foreach ($non_blank_banks as $bank_name) {
                $params[] = $bank_name;
                $types .= 's';
            }
        }
        if ($include_blank) {
            $bank_sql_parts[] = "(tempat_bayar IS NULL OR tempat_bayar = '')";
        }

        if (!empty($bank_sql_parts)) {
            $base_sql .= " AND (" . implode(' OR ', $bank_sql_parts) . ")";
        }
    }
    return $base_sql;
}

function getPjdlAdjustmentData($conn, $tahun, $adjustmentDate, $bankFilters, $jenisFilter, $uraianFilter, $timeFilter, $limitAdjustment)
{
    $params = [];
    $types = '';

    $base_sql = "FROM data_pjdl WHERE tahun_impor = ?";
    $params[] = $tahun;
    $types .= 'i';

    $base_sql .= " AND tgl_bayar >= ? AND tgl_bayar <= ?";
    $params[] = $adjustmentDate . ' 00:00:00';
    $params[] = $adjustmentDate . ' 23:59:59';
    $types .= 'ss';

    if (!empty($jenisFilter)) {
        $base_sql .= " AND (jenis_pajak = ? OR jenis_pajak = CONCAT(?, ' (NonReg)'))";
        $params[] = $jenisFilter;
        $params[] = $jenisFilter;
        $types .= 'ss';
    }

    if (!empty($uraianFilter)) {
        $base_sql .= " AND uraian_pajak = ?";
        $params[] = $uraianFilter;
        $types .= 's';
    }

    $base_sql = applyBankFiltersPjdl($base_sql, $bankFilters, $params, $types);

    $all_day_sql = "SELECT id, tgl_bayar as tgl_pembayaran, pokok, denda, jumlah_bayar as total_pembayaran, tempat_bayar as bank, jenis_pajak, uraian_pajak " . $base_sql . " ORDER BY tgl_bayar ASC";

    $stmt_all = $conn->prepare($all_day_sql);
    if (!empty($params)) {
        $stmt_all->bind_param($types, ...$params);
    }
    $stmt_all->execute();
    $all_data = $stmt_all->get_result()->fetch_all(MYSQLI_ASSOC);

    $data_akhir = [];
    $data_pelimpahan = [];
    foreach ($all_data as &$row) {
        if (!empty($row['uraian_pajak'])) {
            $row['uraian_pajak'] = str_replace(' - ', '-', $row['uraian_pajak']);
        }

        $time_str = substr($row['tgl_pembayaran'], 11);
        if ($time_str >= '17:00:01') {
            $data_pelimpahan[] = $row;
        } else {
            $data_akhir[] = $row;
        }
    }
    unset($row);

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

function getPjdlData($conn, $tahun, $page = 1, $limit = 100, $startDate = '', $endDate = '', $bankFilters = [], $jenisFilter = '', $uraianFilter = '', $timeFilter = 'semua', $limitAdjustment = 0)
{
    $isAdjustmentMode = (!empty($startDate) && !empty($endDate) && $startDate === $endDate);

    if ($isAdjustmentMode) {
        return getPjdlAdjustmentData($conn, $tahun, $startDate, $bankFilters, $jenisFilter, $uraianFilter, $timeFilter, $limitAdjustment);
    }

    if (session_status() === PHP_SESSION_NONE) session_start();

    $cacheKey = md5(serialize([
        'tahun' => $tahun,
        'start' => $startDate,
        'end' => $endDate,
        'banks' => $bankFilters,
        'jenis' => $jenisFilter,
        'uraian' => $uraianFilter,
        'time' => $timeFilter
    ]));

    $summary_data = null;

    if (
        isset($_SESSION['pjdl_summary_cache']) &&
        $_SESSION['pjdl_summary_cache']['key'] === $cacheKey
    ) {
        $summary_data = $_SESSION['pjdl_summary_cache']['data'];
    } else {
        $params = [];
        $types = '';
        $base_sql = "FROM data_pjdl WHERE tahun_impor = ?";
        $params[] = $tahun;
        $types .= 'i';

        if (!empty($startDate) && !empty($endDate)) {
            $base_sql .= " AND tgl_bayar >= ? AND tgl_bayar <= ?";
            $params[] = $startDate . ' 00:00:00';
            $params[] = $endDate . ' 23:59:59';
            $types .= 'ss';
        }

        if (!empty($jenisFilter)) {
            $base_sql .= " AND (jenis_pajak = ? OR jenis_pajak = CONCAT(?, ' (NonReg)'))";
            $params[] = $jenisFilter;
            $params[] = $jenisFilter;
            $types .= 'ss';
        }

        if (!empty($uraianFilter)) {
            $base_sql .= " AND uraian_pajak = ?";
            $params[] = $uraianFilter;
            $types .= 's';
        }

        if ($timeFilter === 'akhir') {
            $base_sql .= " AND TIME(tgl_bayar) BETWEEN '00:00:00' AND '17:00:00'";
        } elseif ($timeFilter === 'pelimpahan') {
            $base_sql .= " AND TIME(tgl_bayar) BETWEEN '17:00:01' AND '23:59:59'";
        }

        $base_sql = applyBankFiltersPjdl($base_sql, $bankFilters, $params, $types);

        $summary_sql = "SELECT 
                            COUNT(id) as total_records, 
                            SUM(pokok) as total_pokok,
                            SUM(denda) as total_denda,
                            SUM(jumlah_bayar) as total_pembayaran
                        " . $base_sql;

        $stmt_summary = $conn->prepare($summary_sql);
        if (!empty($params)) {
            $stmt_summary->bind_param($types, ...$params);
        }
        $stmt_summary->execute();
        $summary_data = $stmt_summary->get_result()->fetch_assoc();

        $_SESSION['pjdl_summary_cache'] = [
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

    $current_base_sql = $_SESSION['pjdl_summary_cache']['base_sql'];
    $current_params = $_SESSION['pjdl_summary_cache']['params'];
    $current_types = $_SESSION['pjdl_summary_cache']['types'];

    $data_sql = "SELECT id, tgl_bayar as tgl_pembayaran, pokok, denda, jumlah_bayar as total_pembayaran, tempat_bayar as bank, jenis_pajak, uraian_pajak "
        . $current_base_sql . " ORDER BY tgl_bayar DESC LIMIT ? OFFSET ?";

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

    foreach ($data as &$row) {
        if (!empty($row['uraian_pajak'])) {
            $row['uraian_pajak'] = str_replace(' - ', '-', $row['uraian_pajak']);
        }
    }
    unset($row);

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

function deletePjdlData($conn, $tahun)
{
    $conn->begin_transaction();
    try {
        $stmt = $conn->prepare("DELETE FROM data_pjdl WHERE tahun_impor = ?");
        $stmt->bind_param("i", $tahun);
        $stmt->execute();
        $affected_rows = $stmt->affected_rows;
        $conn->commit();

        clearPjdlCache();

        return ['success' => true, 'message' => "Berhasil menghapus {$affected_rows} baris data PJDL untuk tahun {$tahun}."];
    } catch (Exception $e) {
        $conn->rollback();
        return ['success' => false, 'message' => 'Gagal menghapus data: ' . $e->getMessage(), 'status' => 500];
    }
}

function updatePjdlImportProgress($processed, $total)
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $_SESSION['pjdl_import_progress'] = [
        'processed' => $processed,
        'total' => $total,
        'percent' => ($total > 0) ? round(($processed / $total) * 100) : 0
    ];
    session_write_close();
}

function getPjdlImportProgress()
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $progress = $_SESSION['pjdl_import_progress'] ?? ['processed' => 0, 'total' => 0, 'percent' => 0];
    session_write_close();
    return $progress;
}

function handlePjdlImport($conn, $file, $tahun)
{
    updatePjdlImportProgress(0, 0);
    clearPjdlCache();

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

            if (array_search('NPWPD', $rowData) !== false || array_search('NAMA WP', $rowData) !== false) {
                $headerRowIndex = $row->getRowIndex();
                $headerMap = array_flip($rowData);
                break;
            }
        }

        if ($headerRowIndex === -1) {
            $spreadsheet->disconnectWorksheets();
            return ['success' => false, 'message' => 'Header "NPWPD" atau "Nama WP" tidak ditemukan.', 'status' => 400];
        }

        $flexibleMapping = [
            'jenis_pajak' => ['JENIS PAJAK', 'JENIS'],
            'rekening_pajak' => ['REKENING PAJAK', 'KODE REKENING'],
            'uraian_pajak' => ['URAIAN PAJAK', 'URAIAN'],
            'jenis_pelaporan' => ['JENIS PELAPORAN', 'TIPE LAPORAN'],
            'nama_pajak' => ['NAMA PAJAK'],
            'no_pelaporan' => ['NO. PELAPORAN', 'NOMOR PELAPORAN'],
            'npwpd' => ['NPWPD', 'IDPEL', 'ID PELANGGAN'],
            'nama_wp' => ['NAMA WP', 'NAMA WAJIB PAJAK', 'NAMA'],
            'alamat_wp' => ['ALAMAT WP', 'ALAMAT'],
            'tahun_pajak' => ['TAHUN PAJAK', 'TAHUN'],
            'masa_pajak' => ['MASA PAJAK', 'MASA'],
            'kecamatan_op' => ['KECAMATAN OP', 'KECAMATAN'],
            'kelurahan_op' => ['KELURAHAN OP', 'KELURAHAN'],
            'tgl_jatuh_tempo' => ['TGL JATUH TEMPO', 'JATUH TEMPO'],
            'pokok' => ['POKOK (RP)', 'POKOK', 'TAGIHAN', 'POKOK_BAYAR', 'RP_PTL', 'RP PTL', 'NILAI POKOK', 'KETETAPAN'],
            'denda' => ['DENDA (RP)', 'DENDA', 'SANKSI', 'DENDA_ADM', 'RP_BK', 'RP BK', 'SANKSI ADM'],
            'pokok_opsen' => ['POKOK OPSEN (RP)', 'POKOK OPSEN'],
            'denda_opsen' => ['DENDA OPSEN (RP)', 'DENDA OPSEN'],
            'jumlah_bayar' => ['JUMLAH BAYAR (RP)', 'JUMLAH BAYAR', 'TOTAL BAYAR', 'TOTAL', 'TOTAL_BAYAR', 'RP_TAG', 'RP TAG', 'TOTAL TAGIHAN'],
            'status' => ['STATUS', 'KET LUNAS'],
            'tgl_lapor' => ['TANGGAL LAPOR', 'TGL LAPOR'],
            'tgl_bayar' => ['TANGGAL BAYAR', 'TGL BAYAR', 'WAKTU BAYAR'],
            'kode_bayar' => ['KODE BAYAR', 'KODE LOKET', 'KODE_BAYAR', 'CHANNEL', 'ID_TRANSAKSI'],
            'tempat_bayar' => ['TEMPAT BAYAR', 'BANK', 'LOKET', 'USER ID'],
            'keterangan' => ['KETERANGAN', 'KET'],
            'no_va' => ['NO VA', 'VIRTUAL ACCOUNT'],
            'no_qris' => ['NO QRIS', 'QRIS'],
            'no_rrn' => ['NO RRN', 'RRN']
        ];

        $highestRow = $worksheet->getHighestRow();
        $totalRows = max(0, $highestRow - $headerRowIndex);
        updatePjdlImportProgress(0, $totalRows);

        $conn->begin_transaction();

        $columns = array_keys($flexibleMapping);
        $columns[] = 'tahun_impor';
        $colStr = implode(',', $columns);

        $placeholders = '(' . str_repeat('?,', 28) . '?)';
        $sql = "INSERT IGNORE INTO data_pjdl ($colStr) VALUES ";
        $types = str_repeat('s', 29);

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
                $rowData[] = $cell->getValue();
            }

            $idxCheck = -1;
            foreach ($flexibleMapping['npwpd'] as $h) {
                if (isset($headerMap[$h])) {
                    $idxCheck = $headerMap[$h];
                    break;
                }
            }
            if ($idxCheck === -1) {
                foreach ($flexibleMapping['nama_wp'] as $h) {
                    if (isset($headerMap[$h])) {
                        $idxCheck = $headerMap[$h];
                        break;
                    }
                }
            }

            if ($idxCheck !== -1) {
                $val = trim((string)($rowData[$idxCheck] ?? ''));
                if (empty($val) || str_contains(strtoupper($val), 'TOTAL')) continue;
            }

            $row_params = [];
            foreach ($flexibleMapping as $dbCol => $possibleHeaders) {
                $val = null;
                foreach ($possibleHeaders as $headerName) {
                    if (isset($headerMap[$headerName])) {
                        $val = $rowData[$headerMap[$headerName]] ?? null;
                        break;
                    }
                }

                if (in_array($dbCol, ['pokok', 'denda', 'pokok_opsen', 'denda_opsen', 'jumlah_bayar'])) {
                    $clean = str_replace(['Rp', 'RP', ' '], '', $val ?? '0');
                    if (strpos($clean, ',') !== false) {
                        $clean = str_replace('.', '', $clean);
                        $clean = str_replace(',', '.', $clean);
                    } else {
                        $clean = str_replace('.', '', $clean);
                    }
                    $val = (float)$clean;
                } elseif (in_array($dbCol, ['tgl_jatuh_tempo', 'tgl_lapor', 'tgl_bayar'])) {
                    if (is_numeric($val) && $val > 0) {
                        try {
                            $val = Date::excelToDateTimeObject($val)->format('Y-m-d H:i:s');
                        } catch (Exception $e) {
                            $val = null;
                        }
                    } else if (!empty($val)) {
                        try {
                            $val = (new DateTime($val))->format('Y-m-d H:i:s');
                        } catch (Exception $e) {
                            $val = null;
                        }
                    } else {
                        $val = null;
                    }
                } else {
                    $val = (string)$val;
                    if ($dbCol === 'uraian_pajak' && !empty($val)) {
                        $val = str_replace(' - ', '-', $val);
                    }
                }
                $row_params[] = $val;
            }
            $row_params[] = $tahun;

            $params = array_merge($params, $row_params);
            $query_placeholders[] = $placeholders;
            $batch_count++;
            $total_processed_counter++;

            if ($batch_count === $batch_size) {
                $stmt = $conn->prepare($sql . implode(',', $query_placeholders));
                $stmt->bind_param(str_repeat($types, $batch_count), ...$params);
                $stmt->execute();
                $total_inserted += $stmt->affected_rows;

                $batch_count = 0;
                $params = [];
                $query_placeholders = [];
                updatePjdlImportProgress($total_processed_counter, $totalRows);
            }
        }

        if ($batch_count > 0) {
            $stmt = $conn->prepare($sql . implode(',', $query_placeholders));
            $stmt->bind_param(str_repeat($types, $batch_count), ...$params);
            $stmt->execute();
            $total_inserted += $stmt->affected_rows;
            updatePjdlImportProgress($total_processed_counter, $totalRows);
        }

        $conn->commit();
        $spreadsheet->disconnectWorksheets();
        unset($spreadsheet);
        unset($reader);

        clearPjdlCache();

        updatePjdlImportProgress($totalRows, $totalRows);

        $duplicates = $total_processed_counter - $total_inserted;
        return [
            'success' => true,
            'message' => "Impor PJDL selesai. Ditemukan: {$total_processed_counter}. Berhasil: {$total_inserted}. Duplikat/Ditolak: {$duplicates}."
        ];
    } catch (Exception $e) {
        $conn->rollback();
        return ['success' => false, 'message' => 'Terjadi kesalahan saat impor: ' . $e->getMessage(), 'status' => 500];
    }
}