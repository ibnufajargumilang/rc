<?php
require_once __DIR__ . '/../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\IOFactory;

function handleRekonImport($conn, $file)
{
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'message' => 'Gagal mengunggah file.', 'status' => 400];
    }

    try {
        $spreadsheet = IOFactory::load($file['tmp_name']);
        $worksheet = $spreadsheet->getActiveSheet();
        $rows = $worksheet->toArray(null, true, true, false);
    } catch (Exception $e) {
        return ['success' => false, 'message' => 'Gagal membaca file. Pastikan formatnya benar (XLSX atau CSV).', 'status' => 400];
    }

    $headerRowIndex = -1;
    foreach ($rows as $index => $row) {
        if (isset($row[0]) && trim($row[0]) === 'Tgl Posting') {
            $headerRowIndex = $index;
            break;
        }
    }

    if ($headerRowIndex === -1) {
        return ['success' => false, 'message' => 'Header "Tgl Posting" tidak ditemukan di file. Pastikan format file sesuai.', 'status' => 400];
    }

    $dataRows = array_slice($rows, $headerRowIndex + 1);

    if (empty($dataRows)) {
        return ['success' => false, 'message' => 'Tidak ada data transaksi yang ditemukan di bawah header.', 'status' => 400];
    }

    $conn->begin_transaction();
    try {
        $stmt = $conn->prepare("INSERT IGNORE INTO rekon_data (tgl_posting, tgl_valuta, keterangan, mutasi_kredit, bulan, tahun) VALUES (?, ?, ?, ?, ?, ?)");

        $inserted_count = 0;
        $skipped_count = 0;

        foreach ($dataRows as $row) {
            $keterangan_raw = trim($row[2] ?? '');
            $mutasi_kredit_raw = (string)($row[8] ?? '0');

            $cleaned = preg_replace('/[^\d,.]/', '', $mutasi_kredit_raw);
            $last_dot = strrpos($cleaned, '.');
            $last_comma = strrpos($cleaned, ',');

            if ($last_comma > $last_dot) {
                $sanitized = str_replace('.', '', $cleaned);
                $sanitized = str_replace(',', '.', $sanitized);
            } else {
                $sanitized = str_replace(',', '', $cleaned);
            }
            $mutasi_kredit_float = (float)$sanitized;

            if (empty($keterangan_raw) || $mutasi_kredit_float <= 0) {
                continue;
            }

            if (strtoupper($keterangan_raw) === 'SALDO AWAL') {
                continue;
            }

            $tgl_posting_excel = $row[0];
            $tgl_valuta_excel = $row[1];

            try {
                $tgl_posting_obj = is_numeric($tgl_posting_excel) ? \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject($tgl_posting_excel) : new DateTime($tgl_posting_excel);
                $tgl_valuta_obj = is_numeric($tgl_valuta_excel) ? \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject($tgl_valuta_excel) : new DateTime($tgl_valuta_excel);
            } catch (Exception $e) {
                continue;
            }

            $tgl_posting = $tgl_posting_obj->format('Y-m-d');
            $tgl_valuta = $tgl_valuta_obj->format('Y-m-d');
            $keterangan = $keterangan_raw;
            $mutasi_kredit = $mutasi_kredit_float;
            $bulan = (int)$tgl_posting_obj->format('m');
            $tahun_int = (int)$tgl_posting_obj->format('Y');

            $stmt->bind_param("sssdis", $tgl_posting, $tgl_valuta, $keterangan, $mutasi_kredit, $bulan, $tahun_int);
            $stmt->execute();

            if ($stmt->affected_rows > 0) {
                $inserted_count++;
            } else {
                $skipped_count++;
            }
        }
        $stmt->close();
        $conn->commit();

        if ($inserted_count == 0 && $skipped_count == 0) {
            $message = "Tidak ada data transaksi valid yang ditemukan di dalam file untuk diimpor.";
        } elseif ($inserted_count == 0 && $skipped_count > 0) {
            $message = "Impor selesai. Tidak ada data baru yang ditambahkan. Sebanyak {$skipped_count} baris data dilewati karena sudah ada di database.";
        } else {
            $message = "Impor berhasil! Total data baru: {$inserted_count} baris. Data duplikat yang dilewati: {$skipped_count} baris.";
        }

        return ['success' => true, 'message' => $message];
    } catch (Exception $e) {
        $conn->rollback();
        return ['success' => false, 'message' => 'Terjadi kesalahan tidak terduga saat impor: ' . $e->getMessage(), 'status' => 500];
    }
}

function getSplitDetails($conn, $id_rekon_data)
{
    if ($id_rekon_data <= 0) {
        return ['splits' => [], 'id_skpd' => null];
    }

    $stmt_splits = $conn->prepare("SELECT kode_rekening, jumlah FROM rekon_pemecahan WHERE id_rekon_data = ?");
    $stmt_splits->bind_param("i", $id_rekon_data);
    $stmt_splits->execute();
    $splits = $stmt_splits->get_result()->fetch_all(MYSQLI_ASSOC);

    $stmt_parent = $conn->prepare("SELECT id_skpd FROM rekon_data WHERE id = ?");
    $stmt_parent->bind_param("i", $id_rekon_data);
    $stmt_parent->execute();
    $parent_data = $stmt_parent->get_result()->fetch_assoc();

    return [
        'splits' => $splits,
        'id_skpd' => $parent_data['id_skpd'] ?? null
    ];
}

function saveSplitDetails($conn, $data)
{
    $id_rekon_data = (int)($data['id_rekon_data'] ?? 0);
    $id_skpd = empty($data['id_skpd']) ? null : (int)$data['id_skpd'];
    $splits = $data['splits'] ?? [];

    if ($id_rekon_data <= 0) {
        return ['success' => false, 'message' => 'Data tidak lengkap.', 'status' => 400];
    }

    $conn->begin_transaction();
    try {
        $stmt_parent = $conn->prepare("SELECT keterangan FROM rekon_data WHERE id = ?");
        $stmt_parent->bind_param("i", $id_rekon_data);
        $stmt_parent->execute();
        $parent_keterangan = $stmt_parent->get_result()->fetch_assoc()['keterangan'] ?? '';

        $stmt_delete = $conn->prepare("DELETE FROM rekon_pemecahan WHERE id_rekon_data = ?");
        $stmt_delete->bind_param("i", $id_rekon_data);
        $stmt_delete->execute();

        if (!empty($splits)) {
            $stmt_insert = $conn->prepare("INSERT INTO rekon_pemecahan (id_rekon_data, kode_rekening, jumlah, keterangan_pemecahan) VALUES (?, ?, ?, ?)");
            foreach ($splits as $split) {
                $kode_rekening = !empty($split['kode_rekening']) ? $split['kode_rekening'] : null;
                $jumlah = (float)$split['jumlah'];

                if ($jumlah > 0) {
                    $stmt_insert->bind_param("isds", $id_rekon_data, $kode_rekening, $jumlah, $parent_keterangan);
                    $stmt_insert->execute();
                }
            }
        }

        $new_status = !empty($splits) ? 'Pecah' : 'Utuh';
        $stmt_update = $conn->prepare("UPDATE rekon_data SET status_pemecahan = ?, id_skpd = ? WHERE id = ?");
        $stmt_update->bind_param("sii", $new_status, $id_skpd, $id_rekon_data);
        $stmt_update->execute();

        $conn->commit();
        return ['success' => true, 'message' => 'Pemecahan transaksi berhasil disimpan.'];
    } catch (Exception $e) {
        $conn->rollback();
        return ['success' => false, 'message' => 'Gagal menyimpan data: ' . $e->getMessage(), 'status' => 500];
    }
}

function getRekonData($conn, $tahun, $page = 1, $limit = 100, $search = '', $filters = [])
{
    $offset = ($page - 1) * $limit;
    $params = [];
    $types = '';

    $base_sql = "FROM rekon_data rd LEFT JOIN master_skpd ms ON rd.id_skpd = ms.id WHERE rd.tahun = ?";
    $params[] = $tahun;
    $types .= 'i';

    if (!empty($filters['startDate']) && !empty($filters['endDate'])) {
        $base_sql .= " AND rd.tgl_posting BETWEEN ? AND ?";
        $params[] = $filters['startDate'];
        $params[] = $filters['endDate'];
        $types .= 'ss';
    }

    if (!empty($search)) {
        $base_sql .= " AND (rd.keterangan LIKE ? OR ms.nama_skpd LIKE ?)";
        $search_term = '%' . $search . '%';
        $params[] = $search_term;
        $params[] = $search_term;
        $types .= 'ss';
    }

    if (!empty($filters['no_skpd'])) {
        $base_sql .= " AND rd.id_skpd IS NULL";
    }
    if (!empty($filters['not_split'])) {
        $base_sql .= " AND rd.status_pemecahan = 'Utuh'";
    }
    if (!empty($filters['no_rekening'])) {
        $base_sql .= " AND EXISTS (SELECT 1 FROM rekon_pemecahan rp WHERE rp.id_rekon_data = rd.id AND rp.kode_rekening IS NULL)";
    }

    if (!empty($filters['skpd_ids']) && is_array($filters['skpd_ids'])) {
        $placeholders = implode(',', array_fill(0, count($filters['skpd_ids']), '?'));
        $base_sql .= " AND rd.id_skpd IN ($placeholders)";
        foreach ($filters['skpd_ids'] as $skpd_id) {
            $params[] = (int)$skpd_id;
            $types .= 'i';
        }
    }

    $summary_sql = "SELECT COUNT(rd.id) as total_records, SUM(rd.mutasi_kredit) as total_kredit " . $base_sql;
    $stmt_summary = $conn->prepare($summary_sql);
    if (!empty($params)) {
        $stmt_summary->bind_param($types, ...$params);
    }
    $stmt_summary->execute();
    $summary = $stmt_summary->get_result()->fetch_assoc();
    $total_records = $summary['total_records'] ?? 0;
    $total_kredit = $summary['total_kredit'] ?? 0;

    $total_pages = ceil($total_records / $limit);

    $data_sql = "SELECT rd.id, rd.tgl_posting, rd.tgl_valuta, rd.keterangan, rd.mutasi_kredit, rd.status_pemecahan, ms.nama_skpd " . $base_sql . " ORDER BY rd.tgl_posting DESC, rd.id DESC LIMIT ? OFFSET ?";

    $data_params = $params;
    $data_types = $types;
    $data_params[] = $limit;
    $data_params[] = $offset;
    $data_types .= 'ii';

    $stmt_data = $conn->prepare($data_sql);
    if (!empty($data_params)) {
        $stmt_data->bind_param($data_types, ...$data_params);
    }
    $stmt_data->execute();
    $result = $stmt_data->get_result();
    $data = $result->fetch_all(MYSQLI_ASSOC);

    return [
        'data' => $data,
        'total_pages' => (int)$total_pages,
        'current_page' => (int)$page,
        'total_records' => (int)$total_records,
        'total_kredit' => (float)$total_kredit
    ];
}

function deleteRekonData($conn, $tahun)
{
    $conn->begin_transaction();
    try {
        $stmt1 = $conn->prepare("DELETE FROM rekon_data WHERE tahun = ?");
        $stmt1->bind_param("i", $tahun);
        $stmt1->execute();
        $affected_rekon = $stmt1->affected_rows;

        $conn->commit();
        return ['success' => true, 'message' => "Berhasil menghapus {$affected_rekon} baris data RC."];
    } catch (Exception $e) {
        $conn->rollback();
        return ['success' => false, 'message' => 'Gagal menghapus data: ' . $e->getMessage(), 'status' => 500];
    }
}

function saveBulkSplitDetails($conn, $data)
{
    $ids = $data['ids'] ?? [];
    $id_skpd = empty($data['id_skpd']) ? null : (int)$data['id_skpd'];
    $kode_rekening = empty($data['kode_rekening']) ? null : $data['kode_rekening'];

    if (empty($ids) || !is_array($ids) || $id_skpd === null || $kode_rekening === null) {
        return ['success' => false, 'message' => 'Data tidak lengkap. ID, SKPD, dan Rekening wajib diisi.', 'status' => 400];
    }

    $conn->begin_transaction();
    try {
        $stmt_parent = $conn->prepare("SELECT keterangan, mutasi_kredit FROM rekon_data WHERE id = ?");
        $stmt_delete = $conn->prepare("DELETE FROM rekon_pemecahan WHERE id_rekon_data = ?");
        $stmt_insert = $conn->prepare("INSERT INTO rekon_pemecahan (id_rekon_data, kode_rekening, jumlah, keterangan_pemecahan) VALUES (?, ?, ?, ?)");
        $stmt_update = $conn->prepare("UPDATE rekon_data SET status_pemecahan = 'Pecah', id_skpd = ? WHERE id = ?");

        $processed_count = 0;

        foreach ($ids as $id) {
            $id_rekon_data = (int)$id;
            if ($id_rekon_data <= 0) continue;

            $stmt_parent->bind_param("i", $id_rekon_data);
            $stmt_parent->execute();
            $parent_data = $stmt_parent->get_result()->fetch_assoc();

            if ($parent_data) {
                $parent_keterangan = $parent_data['keterangan'];
                $mutasi_kredit_full = (float)$parent_data['mutasi_kredit'];

                $stmt_delete->bind_param("i", $id_rekon_data);
                $stmt_delete->execute();

                $stmt_insert->bind_param("isds", $id_rekon_data, $kode_rekening, $mutasi_kredit_full, $parent_keterangan);
                $stmt_insert->execute();

                $stmt_update->bind_param("ii", $id_skpd, $id_rekon_data);
                $stmt_update->execute();

                $processed_count++;
            }
        }

        $stmt_parent->close();
        $stmt_delete->close();
        $stmt_insert->close();
        $stmt_update->close();

        $conn->commit();
        return ['success' => true, 'message' => "Pecah masal berhasil. Total {$processed_count} transaksi telah diproses."];
    } catch (Exception $e) {
        $conn->rollback();
        return ['success' => false, 'message' => 'Gagal menyimpan data pecah masal: ' . $e->getMessage(), 'status' => 500];
    }
}