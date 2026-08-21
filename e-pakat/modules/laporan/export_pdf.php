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
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Cetak Laporan Kerja Sama - e-PAKAT</title>
    <style>
        body {
            font-family: "Times New Roman", Times, serif;
            color: #000;
            padding: 20px;
            font-size: 12pt;
        }
        .header-table {
            width: 100%;
            border-bottom: 3px double #000;
            padding-bottom: 10px;
            margin-bottom: 20px;
        }
        .header-table td {
            text-align: center;
        }
        .header-table h3 {
            margin: 0;
            font-size: 16pt;
            text-transform: uppercase;
            font-weight: bold;
        }
        .header-table h4 {
            margin: 2px 0;
            font-size: 14pt;
            font-weight: bold;
        }
        .header-table p {
            margin: 2px 0;
            font-size: 10pt;
            font-style: italic;
        }
        .report-title {
            text-align: center;
            font-weight: bold;
            font-size: 13pt;
            text-decoration: underline;
            margin-bottom: 15px;
            text-transform: uppercase;
        }
        .data-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 10pt;
            margin-bottom: 30px;
        }
        .data-table th, .data-table td {
            border: 1px solid #000;
            padding: 6px 8px;
        }
        .data-table th {
            background-color: #f2f2f2;
            text-align: center;
        }
        .signature-table {
            width: 100%;
            margin-top: 30px;
            font-size: 11pt;
            page-break-inside: avoid;
        }
        .signature-table td {
            vertical-align: top;
        }
        @media print {
            .no-print {
                display: none;
            }
            body {
                padding: 0;
            }
        }
    </style>
</head>
<body>

    <!-- NO PRINT ACTION BAR -->
    <div class="no-print" style="background: #e9ecef; padding: 12px; margin-bottom: 20px; border-radius: 6px; display: flex; justify-content: space-between; align-items: center;">
        <div>
            <strong>Pratinjau Cetak / Ekspor PDF</strong> - Silakan pilih "Save as PDF" pada jendela cetak browser.
        </div>
        <div>
            <button onclick="window.print()" style="background: #001f3f; color: white; border: none; padding: 8px 16px; border-radius: 4px; cursor: pointer; font-weight: bold;">
                🖨️ Cetak / Simpan PDF
            </button>
            <button onclick="window.close()" style="background: #6c757d; color: white; border: none; padding: 8px 16px; border-radius: 4px; cursor: pointer;">
                Tutup
            </button>
        </div>
    </div>

    <!-- KOP SURAT PEMERINTAH (PRD Section 24) -->
    <table class="header-table">
        <tr>
            <td>
                <h3>PEMERINTAH DAERAH</h3>
                <h4>SEKRETARIAT DAERAH</h4>
                <h4>BAGIAN PEMERINTAHAN</h4>
                <p>Aplikasi Elektronik Pengelolaan Administrasi Kerja Sama (e-PAKAT)</p>
            </td>
        </tr>
    </table>

    <div class="report-title">LAPORAN DATA KERJA SAMA PEMERINTAH</div>
    
    <div style="font-size: 10pt; margin-bottom: 10px;">
        Tanggal Cetak : <?php echo date('d F Y'); ?><br>
        Filter Kategori : <?php echo $type ? htmlspecialchars($type) : 'Semua'; ?> | Status : <?php echo $status ? htmlspecialchars($status) : 'Semua'; ?>
    </div>

    <!-- TABEL DATA -->
    <table class="data-table">
        <thead>
            <tr>
                <th width="4%">No</th>
                <th width="14%">No. Registrasi / Dokumen</th>
                <th>Judul Kerja Sama</th>
                <th width="6%">Jenis</th>
                <th width="18%">Pihak Kedua (Mitra)</th>
                <th width="15%">Masa Berlaku</th>
                <th width="12%">Status</th>
            </tr>
        </thead>
        <tbody>
            <?php if (count($reports) > 0): ?>
                <?php $no = 1; foreach ($reports as $r): ?>
                <tr>
                    <td style="text-align: center;"><?php echo $no++; ?></td>
                    <td>
                        <strong><?php echo htmlspecialchars($r['registration_number']); ?></strong>
                        <?php if ($r['document_number']): ?>
                            <br><small><?php echo htmlspecialchars($r['document_number']); ?></small>
                        <?php endif; ?>
                    </td>
                    <td>
                        <strong><?php echo htmlspecialchars($r['title']); ?></strong>
                        <?php if ($r['field']): ?>
                            <br><small>Bidang: <?php echo htmlspecialchars($r['field']); ?></small>
                        <?php endif; ?>
                    </td>
                    <td style="text-align: center;"><?php echo htmlspecialchars($r['type']); ?></td>
                    <td><?php echo htmlspecialchars($r['party2_name'] ?: '-'); ?></td>
                    <td style="text-align: center;">
                        <?php echo $r['start_date'] ? date('d/m/Y', strtotime($r['start_date'])) : '-'; ?> s/d <br>
                        <?php echo $r['end_date'] ? date('d/m/Y', strtotime($r['end_date'])) : '-'; ?>
                    </td>
                    <td style="text-align: center;"><?php echo htmlspecialchars($r['status']); ?></td>
                </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="7" style="text-align: center; padding: 20px;">Tidak ada data kerja sama yang ditemukan.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>

    <!-- TANDA TANGAN -->
    <table class="signature-table">
        <tr>
            <td width="60%"></td>
            <td width="40%" style="text-align: center;">
                Dikeluarkan pada tanggal: <?php echo date('d F Y'); ?><br>
                <strong>Kepala Bagian Pemerintahan</strong><br>
                Sekretariat Daerah<br>
                <br><br><br><br>
                ( ............................................................ )<br>
                NIP. ....................................................
            </td>
        </tr>
    </table>

</body>
</html>
