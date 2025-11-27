<?php

function getPivotData($conn, $tahun, $filters = [])
{
    $params = [$tahun];
    $types = 'i';
    $month_clause = '';

    $months = [];
    $filterType = $filters['type'] ?? 'tahunan';

    switch ($filterType) {
        case 'bulanan':
            $months = [(int)($filters['months'][0] ?? 1)];
            break;
        case 'triwulan':
            $quarter = (int)($filters['quarter'] ?? 1);
            if ($quarter == 1) $months = [1, 2, 3];
            elseif ($quarter == 2) $months = [4, 5, 6];
            elseif ($quarter == 3) $months = [7, 8, 9];
            elseif ($quarter == 4) $months = [10, 11, 12];
            break;
        case 'semester':
            $semester = (int)($filters['semester'] ?? 1);
            if ($semester == 1) $months = [1, 2, 3, 4, 5, 6];
            elseif ($semester == 2) $months = [7, 8, 9, 10, 11, 12];
            break;
        case 'custom':
            $months = array_map('intval', $filters['months'] ?? []);
            break;
        case 'tahunan':
        default:
            $months = range(1, 12);
            break;
    }

    if (!empty($months)) {
        $placeholders = implode(',', array_fill(0, count($months), '?'));
        $month_clause = " AND rd.bulan IN ($placeholders)";
        foreach ($months as $month) {
            $params[] = $month;
            $types .= 'i';
        }
    } else if ($filterType === 'custom' && empty($months)) {
        return ['data' => [], 'grand_total' => 0];
    }

    $sql = "SELECT 
                ms.nama_skpd, 
                rd.id_skpd, 
                rp.kode_rekening, 
                mr.nama_rekening, 
                SUM(rp.jumlah) as total_jumlah
            FROM rekon_pemecahan rp
            JOIN rekon_data rd ON rp.id_rekon_data = rd.id
            LEFT JOIN master_skpd ms ON rd.id_skpd = ms.id
            LEFT JOIN master_rekening mr ON rp.kode_rekening = mr.kode_rekening
            WHERE rd.tahun = ? $month_clause
            GROUP BY rd.id_skpd, rp.kode_rekening
            ORDER BY ms.nama_skpd ASC, rp.kode_rekening ASC";

    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        error_log("Gagal mempersiapkan statement SQL (getPivotData): " . $conn->error);
        return ['data' => [], 'grand_total' => 0, 'error' => $conn->error];
    }

    if (!empty($types) && count($params) > 0) {
        $stmt->bind_param($types, ...$params);
    }

    $stmt->execute();
    $result = $stmt->get_result();

    $pivotData = [];
    $grand_total = 0;

    while ($row = $result->fetch_assoc()) {
        $skpd_id = $row['id_skpd'] ?? 'BLANK';
        $nama_skpd = $row['nama_skpd'] ?? '(Belum Ditentukan)';

        $kode_rekening = $row['kode_rekening'] ?? 'BLANK';
        $nama_rekening = $row['nama_rekening'] ?? '(Rekening tidak ditemukan)';
        $total_jumlah = (float)$row['total_jumlah'];

        $grand_total += $total_jumlah;

        if (!isset($pivotData[$skpd_id])) {
            $pivotData[$skpd_id] = [
                'nama_skpd' => $nama_skpd,
                'total_skpd' => 0,
                'rekening' => []
            ];
        }

        $pivotData[$skpd_id]['total_skpd'] += $total_jumlah;

        $pivotData[$skpd_id]['rekening'][] = [
            'kode_rekening' => $kode_rekening,
            'nama_rekening' => $nama_rekening,
            'total_rekening' => $total_jumlah
        ];
    }

    $stmt->close();

    return [
        'data' => $pivotData,
        'grand_total' => $grand_total
    ];
}

function getPivotDetailData($conn, $tahun, $filters = [])
{
    $params = [$tahun];
    $types = 'i';

    $month_clause = '';
    $months = [];
    $filterType = $filters['type'] ?? 'tahunan';

    switch ($filterType) {
        case 'bulanan':
            $months = [(int)($filters['months'][0] ?? 1)];
            break;
        case 'triwulan':
            $quarter = (int)($filters['quarter'] ?? 1);
            if ($quarter == 1) $months = [1, 2, 3];
            elseif ($quarter == 2) $months = [4, 5, 6];
            elseif ($quarter == 3) $months = [7, 8, 9];
            elseif ($quarter == 4) $months = [10, 11, 12];
            break;
        case 'semester':
            $semester = (int)($filters['semester'] ?? 1);
            if ($semester == 1) $months = [1, 2, 3, 4, 5, 6];
            elseif ($semester == 2) $months = [7, 8, 9, 10, 11, 12];
            break;
        case 'custom':
            $months = array_map('intval', $filters['months'] ?? []);
            break;
        case 'tahunan':
        default:
            $months = range(1, 12);
            break;
    }

    if (!empty($months)) {
        $placeholders = implode(',', array_fill(0, count($months), '?'));
        $month_clause = " AND rd.bulan IN ($placeholders)";
        foreach ($months as $month) {
            $params[] = $month;
            $types .= 'i';
        }
    } else if ($filterType === 'custom' && empty($months)) {
        return [];
    }

    $skpd_clause = '';
    if (isset($filters['id_skpd'])) {
        if ($filters['id_skpd'] === 'BLANK' || $filters['id_skpd'] === null) {
            $skpd_clause = " AND rd.id_skpd IS NULL";
        } else {
            $skpd_clause = " AND rd.id_skpd = ?";
            $params[] = (int)$filters['id_skpd'];
            $types .= 'i';
        }
    }

    $rekening_clause = '';
    if (isset($filters['kode_rekening']) && !empty($filters['kode_rekening'])) {
        if ($filters['kode_rekening'] === 'BLANK') {
            $rekening_clause = " AND (rp.kode_rekening IS NULL OR rp.kode_rekening = '')";
        } else {
            $rekening_clause = " AND rp.kode_rekening = ?";
            $params[] = $filters['kode_rekening'];
            $types .= 's';
        }
    }

    $sql = "SELECT 
                rd.tgl_posting, 
                rd.tgl_valuta, 
                rd.keterangan, 
                rp.jumlah,
                mr.nama_rekening
            FROM rekon_pemecahan rp
            JOIN rekon_data rd ON rp.id_rekon_data = rd.id
            LEFT JOIN master_rekening mr ON rp.kode_rekening = mr.kode_rekening
            WHERE rd.tahun = ? $month_clause $skpd_clause $rekening_clause
            ORDER BY rd.tgl_posting ASC";

    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        error_log("Gagal mempersiapkan statement SQL (getPivotDetailData): " . $conn->error);
        return [];
    }

    if (count($params) > 1) {
        $stmt->bind_param($types, ...$params);
    } else {
        $stmt->bind_param($types, $params[0]);
    }

    $stmt->execute();
    $result = $stmt->get_result();
    $data = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    return $data;
}