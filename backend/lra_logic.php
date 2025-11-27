<?php

function getLRADataNew($conn, $tahun, $parent = null)
{
    $rekeningMap = [];
    $sql_master = "
        SELECT 
            m.kode_rekening,
            m.nama_rekening,
            m.parent_rekening,
            m.is_postable,
            (SELECT COUNT(*) FROM master_rekening child WHERE child.parent_rekening = m.kode_rekening) as child_count
        FROM master_rekening m";

    $result_master = $conn->query($sql_master);
    while ($row = $result_master->fetch_assoc()) {
        $kode = trim($row['kode_rekening']);
        $parent_rek = isset($row['parent_rekening']) ? trim($row['parent_rekening']) : null;
        if ($parent_rek === '') {
            $parent_rek = null;
        }

        $rekeningMap[$kode] = [
            'kode_rekening' => $kode,
            'nama_rekening' => $row['nama_rekening'],
            'parent_rekening' => $parent_rek,
            'is_postable' => (int)$row['is_postable'],
            'child_count' => (int)$row['child_count'],
            'anggaran' => 0.0,
            'realisasi_bulanan' => array_fill(1, 12, 0.0),
            'total_realisasi' => 0.0
        ];
    }
    $result_master->free();

    $sql_anggaran = "SELECT kode_rekening, anggaran FROM transaksi WHERE tahun = ?";
    $stmt_anggaran = $conn->prepare($sql_anggaran);
    $stmt_anggaran->bind_param("i", $tahun);
    $stmt_anggaran->execute();
    $result_anggaran = $stmt_anggaran->get_result();
    while ($row = $result_anggaran->fetch_assoc()) {
        $kode = trim($row['kode_rekening']);
        if (isset($rekeningMap[$kode])) {
            $rekeningMap[$kode]['anggaran'] = (float)$row['anggaran'];
        }
    }
    $stmt_anggaran->close();

    $sql_realisasi = "
        SELECT kode_rekening, bulan, jumlah 
        FROM realisasi_penyesuaian 
        WHERE tahun = ?

        UNION ALL

        SELECT real_auto.kode_rekening AS kode_rekening, real_auto.bulan AS bulan, real_auto.total_kredit AS jumlah
        FROM (
            SELECT 
                rp.kode_rekening AS kode_rekening,
                rd.bulan,
                SUM(rp.jumlah) AS total_kredit
            FROM rekon_data rd
            JOIN rekon_pemecahan rp ON rd.id = rp.id_rekon_data
            WHERE rd.tahun = ? AND rp.kode_rekening IS NOT NULL AND rp.kode_rekening != ''
            GROUP BY rp.kode_rekening, rd.bulan
        ) as real_auto
        WHERE NOT EXISTS (
            SELECT 1 
            FROM realisasi_penyesuaian rp_exist 
            WHERE rp_exist.tahun = ? 
              AND rp_exist.kode_rekening = real_auto.kode_rekening 
              AND rp_exist.bulan = real_auto.bulan
        )
    ";
    $stmt_realisasi = $conn->prepare($sql_realisasi);
    $stmt_realisasi->bind_param("iii", $tahun, $tahun, $tahun);
    $stmt_realisasi->execute();
    $result_realisasi = $stmt_realisasi->get_result();

    while ($row = $result_realisasi->fetch_assoc()) {
        $kode = trim($row['kode_rekening']);
        $bulan = (int)$row['bulan'];
        $jumlah = (float)$row['jumlah'];
        if (isset($rekeningMap[$kode]) && $bulan >= 1 && $bulan <= 12) {
            $rekeningMap[$kode]['realisasi_bulanan'][$bulan] += $jumlah;
        }
    }
    $stmt_realisasi->close();

    $snapshot = $rekeningMap;
    foreach ($snapshot as $kode => $data) {
        $parent_kode = $data['parent_rekening'];
        while ($parent_kode !== null && isset($rekeningMap[$parent_kode])) {
            $rekeningMap[$parent_kode]['anggaran'] += $data['anggaran'];
            for ($i = 1; $i <= 12; $i++) {
                $rekeningMap[$parent_kode]['realisasi_bulanan'][$i] += $data['realisasi_bulanan'][$i];
            }
            $parent_kode = $rekeningMap[$parent_kode]['parent_rekening'];
        }
    }

    $final_data = [];

    foreach ($rekeningMap as $kode => &$data) {
        $data['total_realisasi'] = array_sum($data['realisasi_bulanan']);

        if (($parent === null && $data['parent_rekening'] === null) || $data['parent_rekening'] === $parent) {
            $final_data[] = $data;
        }
    }
    unset($data);

    usort($final_data, function ($a, $b) {
        return strcmp($a['kode_rekening'], $b['kode_rekening']);
    });

    return ['success' => true, 'data' => $final_data];
}

function saveLraPenyesuaian($conn, $data, $tahun)
{
    if (empty($data) || !is_array($data)) {
        return ['success' => false, 'message' => 'Tidak ada data untuk disimpan.', 'status' => 400];
    }

    $conn->begin_transaction();
    try {
        $stmt = $conn->prepare("INSERT INTO realisasi_penyesuaian (kode_rekening, tahun, bulan, jumlah) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE jumlah = VALUES(jumlah)");

        foreach ($data as $item) {
            $kode_rekening = $item['kode_rekening'];
            $bulan = (int)$item['bulan'];
            $jumlah = (float)$item['jumlah'];
            $stmt->bind_param("siid", $kode_rekening, $tahun, $bulan, $jumlah);
            $stmt->execute();
        }

        $conn->commit();
        return ['success' => true, 'message' => 'Perubahan realisasi berhasil disimpan.'];
    } catch (Exception $e) {
        $conn->rollback();
        return ['success' => false, 'message' => 'Gagal menyimpan data penyesuaian: ' . $e->getMessage(), 'status' => 500];
    }
}

function getPenyesuaianData($conn, $tahun)
{
    $sql = "SELECT DISTINCT
                p.kode_rekening,
                m.nama_rekening
            FROM realisasi_penyesuaian p
            LEFT JOIN master_rekening m ON p.kode_rekening = m.kode_rekening
            WHERE p.tahun = ?
            ORDER BY p.kode_rekening ASC";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $tahun);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_all(MYSQLI_ASSOC);
}