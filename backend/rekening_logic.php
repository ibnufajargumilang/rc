<?php

require_once __DIR__ . '/../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\IOFactory;

function getRekeningData($conn, $tahun)
{
    $sql = "SELECT m.*, t.anggaran 
            FROM master_rekening m
            LEFT JOIN transaksi t ON m.kode_rekening = t.kode_rekening AND t.tahun = ?
            ORDER BY m.kode_rekening ASC";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $tahun);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_all(MYSQLI_ASSOC);
}

function saveRekeningData($conn, $data)
{
    $kode_rekening = trim($data['kode_rekening'] ?? '');
    $nama_rekening = trim($data['nama_rekening'] ?? '');
    $parent_rekening = empty($data['parent_rekening']) ? null : trim($data['parent_rekening']);
    $is_postable = (int)($data['is_postable'] ?? 0);
    $original_kode_rekening = trim($data['original_kode_rekening'] ?? '');

    if (empty($kode_rekening) || empty($nama_rekening)) {
        return ['success' => false, 'message' => 'Kode dan Nama Rekening wajib diisi.', 'status' => 400];
    }

    try {
        if (!empty($original_kode_rekening)) {
            $stmt = $conn->prepare("UPDATE master_rekening SET kode_rekening=?, nama_rekening=?, parent_rekening=?, is_postable=? WHERE kode_rekening=?");
            $stmt->bind_param("sssis", $kode_rekening, $nama_rekening, $parent_rekening, $is_postable, $original_kode_rekening);
        } else {
            $stmt = $conn->prepare("INSERT INTO master_rekening (kode_rekening, nama_rekening, parent_rekening, is_postable) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("sssi", $kode_rekening, $nama_rekening, $parent_rekening, $is_postable);
        }

        $stmt->execute();
        return ['success' => true, 'message' => 'Data rekening berhasil disimpan.'];
    } catch (Exception $e) {
        if ($conn->errno == 1062) {
            return ['success' => false, 'message' => 'Gagal menyimpan: Kode Rekening sudah ada.', 'status' => 409];
        }
        return ['success' => false, 'message' => 'Database Error: ' . $e->getMessage(), 'status' => 500];
    }
}

function importRekeningExcel($conn, $file)
{
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ['xls', 'xlsx'])) {
        return ['success' => false, 'message' => 'Format file harus .xls atau .xlsx', 'status' => 400];
    }

    try {
        $spreadsheet = IOFactory::load($file['tmp_name']);
        $sheet = $spreadsheet->getActiveSheet();
        $rows = $sheet->toArray();

        if (count($rows) < 2) {
            return ['success' => false, 'message' => 'File Excel kosong.', 'status' => 400];
        }

        $conn->begin_transaction();

        $sql = "INSERT INTO master_rekening (kode_rekening, nama_rekening, parent_rekening, is_postable) 
                VALUES (?, ?, ?, ?) 
                ON DUPLICATE KEY UPDATE 
                nama_rekening = VALUES(nama_rekening), 
                parent_rekening = VALUES(parent_rekening), 
                is_postable = VALUES(is_postable)";

        $stmt = $conn->prepare($sql);
        $successCount = 0;

        for ($i = 1; $i < count($rows); $i++) {
            $row = $rows[$i];

            $kode = trim($row[0] ?? '');
            $nama = trim($row[1] ?? '');
            $parent = !empty($row[2]) ? trim($row[2]) : null;

            $postableRaw = strtolower(trim($row[3] ?? '0'));
            $is_postable = ($postableRaw == '1' || $postableRaw == 'ya' || $postableRaw == 'yes') ? 1 : 0;

            if (empty($kode) || empty($nama)) continue;

            $stmt->bind_param("sssi", $kode, $nama, $parent, $is_postable);
            $stmt->execute();
            $successCount++;
        }

        $conn->commit();
        return ['success' => true, 'message' => "Impor berhasil! {$successCount} data rekening diproses."];
    } catch (Exception $e) {
        $conn->rollback();
        return ['success' => false, 'message' => 'Gagal memproses file: ' . $e->getMessage(), 'status' => 500];
    }
}