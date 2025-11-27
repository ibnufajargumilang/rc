<?php

function getAnggaranData($conn, $tahun)
{
    $sql = "SELECT m.kode_rekening, m.nama_rekening, t.anggaran 
            FROM master_rekening m
            LEFT JOIN transaksi t ON m.kode_rekening = t.kode_rekening AND t.tahun = ?
            WHERE m.is_postable = 1
            ORDER BY m.kode_rekening ASC";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $tahun);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_all(MYSQLI_ASSOC);
}

function saveAnggaranData($conn, $data, $tahun)
{
    if (empty($data) || !is_array($data)) {
        return ['success' => false, 'message' => 'Tidak ada data valid untuk disimpan.', 'status' => 400];
    }

    $conn->begin_transaction();
    try {
        $sql = "INSERT INTO transaksi (kode_rekening, tahun, anggaran) 
                VALUES (?, ?, ?) 
                ON DUPLICATE KEY UPDATE anggaran = VALUES(anggaran)";

        $stmt = $conn->prepare($sql);

        $count = 0;
        foreach ($data as $item) {
            $kode = $item['kode_rekening'] ?? null;
            $raw_anggaran = $item['anggaran'] ?? 0;

            if (is_string($raw_anggaran)) {
                $clean_anggaran = (float)str_replace(['.', ','], ['', '.'], $raw_anggaran);
            } else {
                $clean_anggaran = (float)$raw_anggaran;
            }

            if ($kode) {
                $stmt->bind_param("sid", $kode, $tahun, $clean_anggaran);
                $stmt->execute();
                $count++;
            }
        }

        $conn->commit();
        return ['success' => true, 'message' => "Berhasil menyimpan perubahan pada {$count} rekening."];
    } catch (Exception $e) {
        $conn->rollback();
        return ['success' => false, 'message' => 'Database Error: ' . $e->getMessage(), 'status' => 500];
    }
}

function resetAnggaranData($conn, $tahun)
{
    try {
        $stmt = $conn->prepare("UPDATE transaksi SET anggaran = 0 WHERE tahun = ?");
        $stmt->bind_param("i", $tahun);
        $stmt->execute();
        $affected_rows = $stmt->affected_rows;
        return ['success' => true, 'message' => "Anggaran untuk tahun {$tahun} berhasil direset. ({$affected_rows} rekening terpengaruh)"];
    } catch (Exception $e) {
        return ['success' => false, 'message' => 'Gagal mereset anggaran: ' . $e->getMessage(), 'status' => 500];
    }
}