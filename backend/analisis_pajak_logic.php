<?php

function getAnalisisPajakData($conn, $tahun, $groupBy, $startDate, $endDate, $pajak_id)
{
    $groupClause = '';
    $selectClause = '';
    $orderBy = '';

    switch ($groupBy) {
        case 'harian':
            $selectClause = "DATE_FORMAT(rd.tgl_posting, '%Y-%m-%d') as label";
            $groupClause = "DATE(rd.tgl_posting)";
            $orderBy = "label ASC";
            break;
        case 'mingguan':
            $selectClause = "CONCAT(YEAR(rd.tgl_posting), '-W', LPAD(WEEK(rd.tgl_posting, 1), 2, '0')) as label";
            $groupClause = "label";
            $orderBy = "label ASC";
            break;
        case 'bulanan':
        default:
            $selectClause = "DATE_FORMAT(rd.tgl_posting, '%Y-%m') as label";
            $groupClause = "label";
            $orderBy = "label ASC";
            break;
    }

    $params = [$tahun];
    $types = 'i';
    $whereClause = "rd.tahun = ?";

    $whereClause .= " AND rp.kode_rekening LIKE '4.%'";

    if ($groupBy === 'harian' && $startDate && $endDate) {
        $whereClause .= " AND rd.tgl_posting BETWEEN ? AND ?";
        $params[] = $startDate;
        $params[] = $endDate;
        $types .= 'ss';
    }

    if (!empty($pajak_id) && $pajak_id !== 'Semua Pajak') {
        $whereClause .= " AND mr_child.parent_rekening = ?";
        $params[] = $pajak_id;
        $types .= 's';
    }

    $sql = "SELECT 
                $selectClause, 
                SUM(rp.jumlah) as total
            FROM rekon_pemecahan rp
            LEFT JOIN rekon_data rd ON rp.id_rekon_data = rd.id
            LEFT JOIN master_rekening mr_child ON rp.kode_rekening = mr_child.kode_rekening
            WHERE $whereClause
            GROUP BY $groupClause
            ORDER BY $orderBy";

    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        error_log("Gagal mempersiapkan statement SQL (getAnalisisPajakData): " . $conn->error);
        throw new Exception("Gagal mempersiapkan query.");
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

    $labels = array_column($data, 'label');
    $dataPoints = array_column($data, 'total');

    return ['labels' => $labels, 'data' => $dataPoints];
}