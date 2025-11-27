<?php
require_once __DIR__ . '/../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\IOFactory;

function handleAnggaranImport($conn, $file)
{
    $allowed_mime_types = [
        'text/csv',
        'application/vnd.ms-excel',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
    ];

    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'message' => 'Gagal mengunggah file.', 'status' => 400];
    }

    try {
        $spreadsheet = IOFactory::load($file['tmp_name']);
        $worksheet = $spreadsheet->getActiveSheet();
        $rows = $worksheet->toArray();
    } catch (\PhpOffice\PhpSpreadsheet\Reader\Exception $e) {
        return ['success' => false, 'message' => 'Gagal membaca file. Pastikan formatnya benar (XLSX atau CSV).', 'status' => 400];
    }

    $headerRowIndex = -1;
    foreach ($rows as $index => $row) {
        if (isset($row[0]) && trim($row[0]) === 'Kode Rekening') {
            $headerRowIndex = $index;
            break;
        }
    }

    if ($headerRowIndex === -1) {
        return ['success' => false, 'message' => 'Header "Kode Rekening" tidak ditemukan di file. Pastikan format file Anda benar.', 'status' => 400];
    }

    $dataRows = array_slice($rows, $headerRowIndex + 3);

    if (empty($dataRows)) {
        return ['success' => false, 'message' => 'File kosong atau tidak ada data yang ditemukan di bawah header.', 'status' => 400];
    }

    $conn->begin_transaction();
    try {
        $stmt_rekening = $conn->prepare("INSERT INTO master_rekening (kode_rekening, nama_rekening, is_postable, parent_rekening) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE nama_rekening = VALUES(nama_rekening), is_postable = VALUES(is_postable), parent_rekening = VALUES(parent_rekening)");
        $stmt_transaksi = $conn->prepare("INSERT INTO transaksi (kode_rekening, tahun, anggaran) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE anggaran = VALUES(anggaran)");

        $tahun = $_SESSION['selected_year'] ?? date('Y');
        $processed_count = 0;

        foreach ($dataRows as $row) {
            if (empty($row[0]) || empty($row[1])) continue;

            $kode_rekening = trim($row[0]);
            $nama_rekening = trim($row[1]);
            $anggaran = isset($row[2]) ? (float)preg_replace('/[^\d.]/', '', $row[2]) : 0;

            $is_postable = preg_match('/^\d+\.\d+\.\d{2}\.\d{2}\.\d{2}\.\d{4}$/', $kode_rekening) ? 1 : 0;
            $parent_rekening = null;
            if (strpos($kode_rekening, '.') !== false) {
                $parts = explode('.', $kode_rekening);
                array_pop($parts);
                if (!empty($parts)) {
                    $parent_rekening = implode('.', $parts);
                }
            }

            $stmt_rekening->bind_param("ssis", $kode_rekening, $nama_rekening, $is_postable, $parent_rekening);
            $stmt_rekening->execute();

            if ($is_postable == 1) {
                $stmt_transaksi->bind_param("sid", $kode_rekening, $tahun, $anggaran);
                $stmt_transaksi->execute();
            }
            $processed_count++;
        }

        $conn->commit();
        logImportHistory($conn, $file['name'], $processed_count, 'Sukses', 'Data berhasil diimpor.');
        return ['success' => true, 'message' => "Impor berhasil. Total {$processed_count} baris data telah diproses."];
    } catch (Exception $e) {
        $conn->rollback();
        logImportHistory($conn, $file['name'], 0, 'Gagal', $e->getMessage());
        return ['success' => false, 'message' => 'Terjadi kesalahan saat impor: ' . $e->getMessage(), 'status' => 500];
    }
}

function logImportHistory($conn, $nama_file, $jumlah_baris, $status, $keterangan)
{
    $stmt = $conn->prepare("INSERT INTO import_history (nama_file, jumlah_baris, status, keterangan) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("siss", $nama_file, $jumlah_baris, $status, $keterangan);
    $stmt->execute();
}

function getImportHistory($conn)
{
    $sql = "SELECT nama_file, tgl_import, status, jumlah_baris, keterangan FROM import_history ORDER BY tgl_import DESC LIMIT 50";
    $result = $conn->query($sql);
    return $result->fetch_all(MYSQLI_ASSOC);
}