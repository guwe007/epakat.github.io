<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: ../../auth/login.php");
    exit();
}
require_once '../../config/db.php';

$base_url = '../..';
include '../../includes/header.php';

$category = $_GET['cat'] ?? '';

// Build query
$query = "SELECT c.*, DATEDIFF(c.end_date, CURDATE()) as days_left,
                 p2.instance_name as mitra_name
          FROM cooperations c
          LEFT JOIN cooperation_parties cp ON c.id = cp.cooperation_id AND cp.party_type = 'Pihak Kedua'
          LEFT JOIN parties p2 ON cp.party_id = p2.id
          WHERE c.end_date IS NOT NULL";

if ($category === 'aman') {
    $query .= " AND DATEDIFF(c.end_date, CURDATE()) > 90";
} elseif ($category === 'perhatian') {
    $query .= " AND DATEDIFF(c.end_date, CURDATE()) BETWEEN 30 AND 90";
} elseif ($category === 'segera') {
    $query .= " AND DATEDIFF(c.end_date, CURDATE()) BETWEEN 0 AND 29";
} elseif ($category === 'berakhir') {
    $query .= " AND DATEDIFF(c.end_date, CURDATE()) < 0";
}

if (!empty($_GET['q'])) {
    $searchTerm = '%' . $_GET['q'] . '%';
    $query .= " AND (c.title LIKE '$searchTerm' OR c.registration_number LIKE '$searchTerm' OR p2.instance_name LIKE '$searchTerm')";
}

$query .= " ORDER BY days_left ASC";

try {
    $list = $pdo->query($query)->fetchAll();
} catch (\PDOException $e) {
    $list = [];
}

// Summary counts
$count_aman = $pdo->query("SELECT COUNT(*) FROM cooperations WHERE end_date IS NOT NULL AND DATEDIFF(end_date, CURDATE()) > 90")->fetchColumn();
$count_perhatian = $pdo->query("SELECT COUNT(*) FROM cooperations WHERE end_date IS NOT NULL AND DATEDIFF(end_date, CURDATE()) BETWEEN 30 AND 90")->fetchColumn();
$count_segera = $pdo->query("SELECT COUNT(*) FROM cooperations WHERE end_date IS NOT NULL AND DATEDIFF(end_date, CURDATE()) BETWEEN 0 AND 29")->fetchColumn();
$count_berakhir = $pdo->query("SELECT COUNT(*) FROM cooperations WHERE end_date IS NOT NULL AND DATEDIFF(end_date, CURDATE()) < 0")->fetchColumn();
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2"><i class="bi bi-clock-history text-primary me-2"></i> Monitoring Masa Berlaku Kerja Sama</h1>
</div>

<!-- CATEGORY CARDS -->
<div class="row mb-4">
    <div class="col-md-3 mb-2">
        <a href="index.php?cat=aman" class="text-decoration-none">
            <div class="card bg-success text-white shadow-sm border-0 <?php echo $category === 'aman' ? 'ring-2 ring-dark' : ''; ?>">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="card-title mb-1">Aman (> 90 Hari)</h6>
                            <h2 class="mb-0"><?php echo $count_aman; ?></h2>
                        </div>
                        <i class="bi bi-shield-check display-5 opacity-50"></i>
                    </div>
                </div>
            </div>
        </a>
    </div>

    <div class="col-md-3 mb-2">
        <a href="index.php?cat=perhatian" class="text-decoration-none">
            <div class="card bg-warning text-dark shadow-sm border-0 <?php echo $category === 'perhatian' ? 'ring-2 ring-dark' : ''; ?>">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="card-title mb-1">Perhatian (30-90 Hari)</h6>
                            <h2 class="mb-0"><?php echo $count_perhatian; ?></h2>
                        </div>
                        <i class="bi bi-exclamation-circle display-5 opacity-50"></i>
                    </div>
                </div>
            </div>
        </a>
    </div>

    <div class="col-md-3 mb-2">
        <a href="index.php?cat=segera" class="text-decoration-none">
            <div class="card bg-danger text-white shadow-sm border-0 <?php echo $category === 'segera' ? 'ring-2 ring-dark' : ''; ?>">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="card-title mb-1">Segera Berakhir (&lt; 30 Hari)</h6>
                            <h2 class="mb-0"><?php echo $count_segera; ?></h2>
                        </div>
                        <i class="bi bi-alarm display-5 opacity-50"></i>
                    </div>
                </div>
            </div>
        </a>
    </div>

    <div class="col-md-3 mb-2">
        <a href="index.php?cat=berakhir" class="text-decoration-none">
            <div class="card bg-dark text-white shadow-sm border-0 <?php echo $category === 'berakhir' ? 'ring-2 ring-dark' : ''; ?>">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="card-title mb-1">Telah Berakhir (&lt; 0 Hari)</h6>
                            <h2 class="mb-0"><?php echo $count_berakhir; ?></h2>
                        </div>
                        <i class="bi bi-x-circle display-5 opacity-50"></i>
                    </div>
                </div>
            </div>
        </a>
    </div>
</div>

<!-- FILTER SEARCH -->
<div class="card mb-4 shadow-sm border-0">
    <div class="card-body">
        <form method="GET" action="" class="row g-3">
            <input type="hidden" name="cat" value="<?php echo htmlspecialchars($category); ?>">
            <div class="col-md-9">
                <input type="text" class="form-control" name="q" placeholder="Cari No. Registrasi, Judul, atau Nama Mitra..." value="<?php echo htmlspecialchars($_GET['q'] ?? ''); ?>">
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary w-100" style="background-color: #001f3f;"><i class="bi bi-search"></i> Cari</button>
                <a href="index.php" class="btn btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>

<!-- MONITORING TABLE -->
<div class="table-responsive bg-white shadow-sm rounded">
    <table class="table table-hover align-middle mb-0">
        <thead class="table-dark" style="background-color: #001f3f;">
            <tr>
                <th class="py-3">No. Registrasi</th>
                <th>Jenis</th>
                <th>Judul Kerja Sama & Mitra</th>
                <th>Masa Berlaku</th>
                <th>Sisa Waktu</th>
                <th>Status Kategori</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            <?php if (count($list) > 0): ?>
                <?php foreach ($list as $row): ?>
                <?php 
                    $days = (int)$row['days_left'];
                    if ($days < 0) {
                        $badge_cat = '<span class="badge bg-dark">Berakhir</span>';
                        $days_info = '<span class="text-danger fw-bold">' . abs($days) . ' hari lalu</span>';
                    } elseif ($days < 30) {
                        $badge_cat = '<span class="badge bg-danger">Segera Berakhir (H-' . $days . ')</span>';
                        $days_info = '<span class="text-danger fw-bold">' . $days . ' hari lagi</span>';
                    } elseif ($days <= 90) {
                        $badge_cat = '<span class="badge bg-warning text-dark">Perhatian (H-' . $days . ')</span>';
                        $days_info = '<span class="text-warning fw-bold text-dark">' . $days . ' hari lagi</span>';
                    } else {
                        $badge_cat = '<span class="badge bg-success">Aman</span>';
                        $days_info = '<span class="text-success fw-bold">' . $days . ' hari lagi</span>';
                    }
                ?>
                <tr>
                    <td><strong><?php echo htmlspecialchars($row['registration_number']); ?></strong></td>
                    <td><span class="badge bg-secondary"><?php echo htmlspecialchars($row['type']); ?></span></td>
                    <td>
                        <a href="../kerjasama/detail.php?id=<?php echo $row['id']; ?>" class="fw-bold text-decoration-none">
                            <?php echo htmlspecialchars($row['title']); ?>
                        </a>
                        <br>
                        <small class="text-muted"><i class="bi bi-building"></i> Mitra: <?php echo htmlspecialchars($row['mitra_name'] ?: '-'); ?></small>
                    </td>
                    <td>
                        <?php echo date('d/m/Y', strtotime($row['start_date'])); ?> s/d <br>
                        <strong><?php echo date('d/m/Y', strtotime($row['end_date'])); ?></strong>
                    </td>
                    <td><?php echo $days_info; ?></td>
                    <td><?php echo $badge_cat; ?></td>
                    <td>
                        <div class="btn-group btn-group-sm">
                            <a href="../kerjasama/detail.php?id=<?php echo $row['id']; ?>" class="btn btn-outline-info" title="Detail"><i class="bi bi-eye"></i></a>
                            <?php if ($_SESSION['role'] === 'admin'): ?>
                            <a href="../kerjasama/form.php?extend=<?php echo $row['id']; ?>" class="btn btn-warning text-dark" title="Perpanjang"><i class="bi bi-arrow-repeat"></i> Perpanjang</a>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="7" class="text-center py-4 text-muted">Tidak ada data monitoring yang sesuai.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php include '../../includes/footer.php'; ?>
