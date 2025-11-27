<?php

function getSkpdData($conn)
{
    $sql = "SELECT id, kode_skpd, nama_skpd FROM master_skpd ORDER BY kode_skpd ASC";
    $result = $conn->query($sql);
    return $result->fetch_all(MYSQLI_ASSOC);
}

function saveSkpdData($conn, $data)
{
    $id = $data['id'] ?? null;
    $kode_skpd = $data['kode_skpd'] ?? '';
    $nama_skpd = $data['nama_skpd'] ?? '';

    if (empty($kode_skpd) || empty($nama_skpd)) {
        return ['success' => false, 'message' => 'Kode dan Nama SKPD wajib diisi.', 'status' => 400];
    }

    try {
        if (empty($id)) {
            $stmt = $conn->prepare("INSERT INTO master_skpd (kode_skpd, nama_skpd) VALUES (?, ?)");
            $stmt->bind_param("ss", $kode_skpd, $nama_skpd);
        } else {
            $stmt = $conn->prepare("UPDATE master_skpd SET kode_skpd=?, nama_skpd=? WHERE id=?");
            $stmt->bind_param("ssi", $kode_skpd, $nama_skpd, $id);
        }

        $stmt->execute();
        return ['success' => true, 'message' => 'Data SKPD berhasil disimpan.'];
    } catch (Exception $e) {
        if ($conn->errno == 1062) {
            return ['success' => false, 'message' => 'Gagal menyimpan: Kode SKPD ini sudah ada.', 'status' => 409];
        }
        return ['success' => false, 'message' => 'Gagal menyimpan data: ' . $e->getMessage(), 'status' => 500];
    }
}

function deleteSkpdData($conn, $data)
{
    $id = $data['id'] ?? 0;

    if ($id <= 0) {
        return ['success' => false, 'message' => 'ID SKPD tidak valid.', 'status' => 400];
    }

    try {
        $stmt = $conn->prepare("DELETE FROM master_skpd WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();

        if ($stmt->affected_rows > 0) {
            return ['success' => true, 'message' => 'Data SKPD berhasil dihapus.'];
        } else {
            return ['success' => false, 'message' => 'Data SKPD tidak ditemukan.', 'status' => 404];
        }
    } catch (Exception $e) {
        return ['success' => false, 'message' => 'Gagal menghapus data: ' . $e->getMessage(), 'status' => 500];
    }
}