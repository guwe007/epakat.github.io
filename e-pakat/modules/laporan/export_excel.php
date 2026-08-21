<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    exit('Akses ditolak.');
}
require_once '../../config/db.php';

// Filter
$type = $_GET['type'] ?? '';
$status = $_GET['status'] ?? '';
$year = $_GET['year'] ?? '';
$field = $_GET['field'] ?? '';

$where = [];
$params = [];

if (!empty($type)) {
    $where[] = "c.type = ?";
    $params[] = $type;
}
if (!empty($status)) {
    $where[] = "c.status = ?";
    $params[] = $status;
}
if (!empty($year)) {
    $where[] = "YEAR(c.start_date) = ?";
    $params[] = $year;
}
if (!empty($field)) {
    $where[] = "c.field LIKE ?";
    $params[] = '%' . $field . '%';
}

$query = "SELECT c.*, 
                 p1.instance_name as party1_name, 
                 p2.instance_name as party2_name
          FROM cooperations c
          LEFT JOIN cooperation_parties cp1 ON c.id = cp1.cooperation_id AND cp1.party_type = 'Pihak Pertama'
          LEFT JOIN parties p1 ON cp1.party_id = p1.id
          LEFT JOIN cooperation_parties cp2 ON c.id = cp2.cooperation_id AND cp2.party_type = 'Pihak Kedua'
          LEFT JOIN parties p2 ON cp2.party_id = p2.id";

if ($where) {
    $query .= " WHERE " . implode(" AND ", $where);
}
$query .= " ORDER BY c.start_date DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$reports = $stmt->fetchAll();

// Excel headers
$filename = "Laporan_Kerjasama_ePAKAT_" . date('Ymd_His') . ".xls";
header("Content-Type: application/vnd.ms-excel; charset=utf-8");
header("Content-Disposition: attachment; filename=\"$filename\"");
header("Pragma: no-cache");
header("Expires: 0");
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        table { border-collapse: collapse; width: 100%; font-family: Arial, sans-serif; font-size: 12px; }
        th, td { border: 1px solid #000; padding: 6px 8px; }
        th { background-color: #001f3f; color: #ffffff; text-align: center; }
        .title { font-size: 16px; font-weight: bold; text-align: center; margin-bottom: 5px; }
        .subtitle { font-size: 12px; text-align: center; margin-bottom: 20px; }
    </style>
</head>
<body>
    <div class="title">PEMERINTAH DAERAH - BAGIAN PEMERINTAHAN SEKRETARIAT DAERAH</div>
    <div class="title">LAPORAN DATA ADMINISTRASI KERJA SAMA (e-PAKAT)</div>
    <div class="subtitle">Dicetak pada: <?php echo date('d F Y H:i:s'); ?></div>

    <table>
        <thead>
            <tr>
                <th>No.</th>
                <th>Nomor Registrasi</th>
                <th>Nomor Dokumen</th>
                <th>Judul Kerja Sama</th>
                <th>Jenis</th>
                <th>Pihak Pertama</th>
                <th>Pihak Kedua (Mitra)</th>
                <th>Bidang</th>
                <th>Status</th>
                <th>Tgl Penandatanganan</th>
                <th>Tgl Mulai</th>
                <th>Tgl Berakhir</th>
                <th>Keterangan / Ruang Lingkup</th>
            </tr>
        </thead>
        <tbody>
            <?php if (count($reports) > 0): ?>
                <?php $no = 1; foreach ($reports as $row): ?>
                <tr>
                    <td style="text-align: center;"><?php echo $no++; ?></td>
                    <td><?php echo htmlspecialchars($row['registration_number']); ?></td>
                    <td><?php echo htmlspecialchars($row['document_number'] ?: '-'); ?></td>
                    <td><?php echo htmlspecialchars($row['title']); ?></td>
                    <td style="text-align: center;"><?php echo htmlspecialchars($row['type']); ?></td>
                    <td><?php echo htmlspecialchars($row['party1_name'] ?: 'Pemerintah Daerah'); ?></td>
                    <td><?php echo htmlspecialchars($row['party2_name'] ?: '-'); ?></td>
                    <td><?php echo htmlspecialchars($row['field'] ?: '-'); ?></td>
                    <td style="text-align: center;"><?php echo htmlspecialchars($row['status']); ?></td>
                    <td style="text-align: center;"><?php echo $row['signing_date'] ?: '-'; ?></td>
                    <td style="text-align: center;"><?php echo $row['start_date'] ?: '-'; ?></td>
                    <td style="text-align: center;"><?php echo $row['end_date'] ?: '-'; ?></td>
                    <td><?php echo htmlspecialchars($row['description'] ?: $row['scope']); ?></td>
                </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="13" style="text-align: center;">Tidak ada data kerja sama ditemukan.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</body>
</html>
