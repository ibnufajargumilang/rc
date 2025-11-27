<?php
require_once __DIR__ . '/../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\IOFactory;

function getDashboardSummary($conn, $tahun, $kode_induk = null)
{
    if (!empty($kode_induk)) {
        $sql_anggaran = "SELECT SUM(t.anggaran) as total_anggaran 
                         FROM transaksi t 
                         JOIN master_rekening m ON t.kode_rekening = m.kode_rekening 
                         WHERE t.tahun = ? AND m.kode_rekening LIKE ?";
        $stmt_anggaran = $conn->prepare($sql_anggaran);
        $param = $kode_induk . '%';
        $stmt_anggaran->bind_param("is", $tahun, $param);
    } else {
        $sql_anggaran = "SELECT SUM(anggaran) as total_anggaran FROM transaksi WHERE tahun = ?";
        $stmt_anggaran = $conn->prepare($sql_anggaran);
        $stmt_anggaran->bind_param("i", $tahun);
    }
    $stmt_anggaran->execute();
    $summary_anggaran = $stmt_anggaran->get_result()->fetch_assoc();

    $stmt_realisasi = $conn->prepare("SELECT SUM(mutasi_kredit) as total_realisasi FROM rekon_data WHERE tahun = ?");
    $stmt_realisasi->bind_param("i", $tahun);
    $stmt_realisasi->execute();
    $summary_realisasi = $stmt_realisasi->get_result()->fetch_assoc();

    $sql_rekening_count = "SELECT COUNT(*) as jumlah_rekening FROM master_rekening";
    $result_rekening_count = $conn->query($sql_rekening_count);
    $rekening_count = $result_rekening_count->fetch_assoc();

    return [
        'total_anggaran' => (float)($summary_anggaran['total_anggaran'] ?? 0),
        'total_realisasi' => (float)($summary_realisasi['total_realisasi'] ?? 0),
        'jumlah_rekening' => (int)($rekening_count['jumlah_rekening'] ?? 0)
    ];
}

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
    $kode_rekening = $data['kode_rekening'] ?? '';
    $nama_rekening = $data['nama_rekening'] ?? '';
    $parent_rekening = empty($data['parent_rekening']) ? null : $data['parent_rekening'];
    $is_postable = $data['is_postable'] ?? 0;
    $original_kode_rekening = $data['original_kode_rekening'] ?? '';

    if (empty($kode_rekening) || empty($nama_rekening)) {
        return ['success' => false, 'message' => 'Kode dan Nama Rekening wajib diisi.', 'status' => 400];
    }

    try {
        if (empty($original_kode_rekening)) {
            $stmt = $conn->prepare("INSERT INTO master_rekening (kode_rekening, nama_rekening, parent_rekening, is_postable) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("sssi", $kode_rekening, $nama_rekening, $parent_rekening, $is_postable);
        } else {
            $stmt = $conn->prepare("UPDATE master_rekening SET kode_rekening=?, nama_rekening=?, parent_rekening=?, is_postable=? WHERE kode_rekening=?");
            $stmt->bind_param("sssis", $kode_rekening, $nama_rekening, $parent_rekening, $is_postable, $original_kode_rekening);
        }

        $stmt->execute();
        return ['success' => true, 'message' => 'Data rekening berhasil disimpan.'];
    } catch (Exception $e) {
        if ($conn->errno == 1062) {
            return ['success' => false, 'message' => 'Gagal menyimpan: Kode Rekening ini sudah ada.', 'status' => 409];
        }
        return ['success' => false, 'message' => 'Gagal menyimpan data: ' . $e->getMessage(), 'status' => 500];
    }
}


function getPostableRekening($conn)
{
    $sql = "SELECT kode_rekening, nama_rekening FROM master_rekening WHERE is_postable = 1 ORDER BY kode_rekening ASC";
    $result = $conn->query($sql);
    return $result->fetch_all(MYSQLI_ASSOC);
}

function getJenisPendapatan($conn, $tahun)
{
    $sql = "SELECT DISTINCT
                mr_parent.kode_rekening,
                mr_parent.nama_rekening
            FROM rekon_pemecahan rp
            JOIN master_rekening mr_child ON rp.kode_rekening = mr_child.kode_rekening
            JOIN master_rekening mr_parent ON mr_child.parent_rekening = mr_parent.kode_rekening
            JOIN rekon_data rd ON rp.id_rekon_data = rd.id
            WHERE rd.tahun = ? AND rp.kode_rekening LIKE '4.%' AND mr_child.parent_rekening IS NOT NULL
            ORDER BY mr_parent.kode_rekening ASC";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $tahun);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_all(MYSQLI_ASSOC);
}