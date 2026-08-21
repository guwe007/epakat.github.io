<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: ../../auth/login.php");
    exit();
}
require_once '../../config/db.php';

$base_url = '../..';
include '../../includes/header.php';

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

try {
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $reports = $stmt->fetchAll();
} catch (\PDOException $e) {
    $reports = [];
}
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2"><i class="bi bi-printer text-primary me-2"></i> Laporan & Rekapitulasi Kerja Sama</h1>
</div>

<!-- FILTER CARD -->
<div class="card mb-4 shadow-sm border-0">
    <div class="card-header bg-light fw-bold">
        <i class="bi bi-funnel me-1"></i> Filter Parameter Laporan
    </div>
    <div class="card-body">
        <form method="GET" action="" class="row g-3">
            <div class="col-md-3">
                <label class="form-label small fw-bold">Jenis Kerja Sama</label>
                <select name="type" class="form-select">
                    <option value="">Semua Jenis (MoU & PKS)</option>
                    <option value="MoU" <?php echo $type === 'MoU' ? 'selected' : ''; ?>>MoU (Memorandum of Understanding)</option>
                    <option value="PKS" <?php echo $type === 'PKS' ? 'selected' : ''; ?>>PKS (Perjanjian Kerja Sama)</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-bold">Status Perkembangan</label>
                <select name="status" class="form-select">
                    <option value="">Semua Status</option>
                    <option value="Baru Diusulkan" <?php echo $status === 'Baru Diusulkan' ? 'selected' : ''; ?>>Baru Diusulkan</option>
                    <option value="Proses Pembahasan" <?php echo $status === 'Proses Pembahasan' ? 'selected' : ''; ?>>Proses Pembahasan</option>
                    <option value="Peninjauan" <?php echo $status === 'Peninjauan' ? 'selected' : ''; ?>>Peninjauan</option>
                    <option value="Menunggu Penandatanganan" <?php echo $status === 'Menunggu Penandatanganan' ? 'selected' : ''; ?>>Menunggu Penandatanganan</option>
                    <option value="Aktif" <?php echo $status === 'Aktif' ? 'selected' : ''; ?>>Aktif</option>
                    <option value="Akan Berakhir" <?php echo $status === 'Akan Berakhir' ? 'selected' : ''; ?>>Akan Berakhir</option>
                    <option value="Berakhir" <?php echo $status === 'Berakhir' ? 'selected' : ''; ?>>Berakhir</option>
                    <option value="Dihentikan" <?php echo $status === 'Dihentikan' ? 'selected' : ''; ?>>Dihentikan</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-bold">Tahun</label>
                <input type="number" name="year" class="form-control" placeholder="2026" value="<?php echo htmlspecialchars($year); ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-bold">Bidang</label>
                <input type="text" name="field" class="form-control" placeholder="Pendidikan, IT..." value="<?php echo htmlspecialchars($field); ?>">
            </div>
            <div class="col-md-2 d-flex align-items-end">
                <button type="submit" class="btn btn-primary w-100" style="background-color: #001f3f;"><i class="bi bi-filter"></i> Terapkan</button>
            </div>
        </form>
    </div>
</div>

<!-- ACTION EXPORT BUTTONS -->
<div class="d-flex justify-content-between align-items-center mb-3">
    <div class="text-muted small">
        Menampilkan <strong><?php echo count($reports); ?></strong> data hasil filter.
    </div>
    <div class="d-flex gap-2">
        <?php 
            $query_params = http_build_query($_GET); 
        ?>
        <a href="export_excel.php?<?php echo $query_params; ?>" class="btn btn-success btn-sm">
            <i class="bi bi-file-earmark-excel me-1"></i> Ekspor ke Excel (XLSX)
        </a>
        <a href="export_pdf.php?<?php echo $query_params; ?>" target="_blank" class="btn btn-danger btn-sm">
            <i class="bi bi-file-earmark-pdf me-1"></i> Cetak / PDF Formal
        </a>
    </div>
</div>

<!-- REPORT TABLE -->
<div class="table-responsive bg-white shadow-sm rounded">
    <table class="table table-hover table-striped align-middle mb-0 small">
        <thead class="table-dark" style="background-color: #001f3f;">
            <tr>
                <th>No.</th>
                <th>No. Registrasi</th>
                <th>No. Dokumen</th>
                <th>Judul Kerja Sama</th>
                <th>Jenis</th>
                <th>Pihak Pertama</th>
                <th>Pihak Kedua (Mitra)</th>
                <th>Masa Berlaku</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            <?php if (count($reports) > 0): ?>
                <?php $no = 1; foreach ($reports as $r): ?>
                <tr>
                    <td><?php echo $no++; ?></td>
                    <td><strong><?php echo htmlspecialchars($r['registration_number']); ?></strong></td>
                    <td><?php echo htmlspecialchars($r['document_number'] ?: '-'); ?></td>
                    <td>
                        <a href="../kerjasama/detail.php?id=<?php echo $r['id']; ?>" class="fw-bold text-decoration-none">
                            <?php echo htmlspecialchars($r['title']); ?>
                        </a>
                    </td>
                    <td><span class="badge bg-secondary"><?php echo htmlspecialchars($r['type']); ?></span></td>
                    <td><?php echo htmlspecialchars($r['party1_name'] ?: 'Pemerintah Daerah'); ?></td>
                    <td><?php echo htmlspecialchars($r['party2_name'] ?: '-'); ?></td>
                    <td>
                        <?php echo $r['start_date'] ? date('d/m/Y', strtotime($r['start_date'])) : '-'; ?> s/d <br>
                        <?php echo $r['end_date'] ? date('d/m/Y', strtotime($r['end_date'])) : '-'; ?>
                    </td>
                    <td><span class="badge bg-info text-dark"><?php echo htmlspecialchars($r['status']); ?></span></td>
                </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="9" class="text-center py-4 text-muted">Tidak ada data kerja sama yang sesuai filter.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php include '../../includes/footer.php'; ?>
