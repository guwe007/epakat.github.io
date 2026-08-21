<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: ../../auth/login.php");
    exit();
}
require_once '../../config/db.php';

$base_url = '../..';
include '../../includes/header.php';

// 1. Statistics Cards (Fixed Syntax & Real-time Monitoring Logic)
$category = $_GET['cat'] ?? '';
try {
    $stats = [
        'total' => $pdo->query("SELECT COUNT(*) FROM cooperations")->fetchColumn(),
        'aktif' => $pdo->query("SELECT COUNT(*) FROM cooperations WHERE status = 'Aktif'")->fetchColumn(),
        'proses' => $pdo->query("SELECT COUNT(*) FROM cooperations WHERE status IN ('Baru Diusulkan', 'Proses Pembahasan', 'Peninjauan', 'Menunggu Penandatanganan')")->fetchColumn(),
        'aman' => $pdo->query("SELECT COUNT(*) FROM cooperations WHERE end_date IS NOT NULL AND DATEDIFF(end_date, CURDATE()) > 90 AND status NOT IN ('Berakhir', 'Dihentikan')")->fetchColumn(),
        'perhatian' => $pdo->query("SELECT COUNT(*) FROM cooperations WHERE end_date IS NOT NULL AND DATEDIFF(end_date, CURDATE()) BETWEEN 30 AND 90 AND status NOT IN ('Berakhir', 'Dihentikan')")->fetchColumn(),
        'segera' => $pdo->query("SELECT COUNT(*) FROM cooperations WHERE end_date IS NOT NULL AND DATEDIFF(end_date, CURDATE()) BETWEEN 0 AND 29 AND status NOT IN ('Berakhir', 'Dihentikan')")->fetchColumn(),
        'berakhir' => $pdo->query("SELECT COUNT(*) FROM cooperations WHERE status IN ('Berakhir', 'Dihentikan') OR (end_date IS NOT NULL AND DATEDIFF(end_date, CURDATE()) < 0)")->fetchColumn(),
        'mou' => $pdo->query("SELECT COUNT(*) FROM cooperations WHERE type = 'MoU'")->fetchColumn(),
        'pks' => $pdo->query("SELECT COUNT(*) FROM cooperations WHERE type = 'PKS'")->fetchColumn(),
    ];
} catch (\PDOException $e) {
    $stats = ['total' => 0, 'aktif' => 0, 'proses' => 0, 'aman' => 0, 'perhatian' => 0, 'segera' => 0, 'berakhir' => 0, 'mou' => 0, 'pks' => 0];
}

// 2. Chart Data: Status Distribution
$status_labels = ['Baru Diusulkan', 'Proses Pembahasan', 'Peninjauan', 'Menunggu TTD', 'Aktif', 'Akan Berakhir', 'Berakhir'];
$status_counts = [];
foreach ($status_labels as $st) {
    $db_st = $st === 'Menunggu TTD' ? 'Menunggu Penandatanganan' : $st;
    $status_counts[] = (int)$pdo->query("SELECT COUNT(*) FROM cooperations WHERE status = '$db_st'")->fetchColumn();
}

// 3. Chart Data: By Year
$year_data = $pdo->query("SELECT YEAR(start_date) as yr, COUNT(*) as cnt FROM cooperations WHERE start_date IS NOT NULL GROUP BY yr ORDER BY yr ASC LIMIT 5")->fetchAll();
$years = [];
$year_counts = [];
foreach ($year_data as $yd) {
    $years[] = $yd['yr'] ?: 'N/A';
    $year_counts[] = (int)$yd['cnt'];
}
if (empty($years)) {
    $years = [date('Y')];
    $year_counts = [$stats['total']];
}

// 4. Chart Data: By Field (Bidang)
$field_data = $pdo->query("SELECT field, COUNT(*) as cnt FROM cooperations WHERE field != '' AND field IS NOT NULL GROUP BY field ORDER BY cnt DESC LIMIT 5")->fetchAll();
$fields = [];
$field_counts = [];
foreach ($field_data as $fd) {
    $fields[] = $fd['field'];
    $field_counts[] = (int)$fd['cnt'];
}

// 5. Monitoring Table Query (Merged from Monitoring Menu)
$query = "SELECT c.*, DATEDIFF(c.end_date, CURDATE()) as days_left,
                 p2.instance_name as mitra_name
          FROM cooperations c
          LEFT JOIN cooperation_parties cp ON c.id = cp.cooperation_id AND cp.party_type = 'Pihak Kedua'
          LEFT JOIN parties p2 ON cp.party_id = p2.id
          WHERE c.end_date IS NOT NULL";

if ($category === 'aman') {
    $query .= " AND DATEDIFF(c.end_date, CURDATE()) > 90 AND c.status NOT IN ('Berakhir', 'Dihentikan')";
} elseif ($category === 'perhatian') {
    $query .= " AND DATEDIFF(c.end_date, CURDATE()) BETWEEN 30 AND 90 AND c.status NOT IN ('Berakhir', 'Dihentikan')";
} elseif ($category === 'segera') {
    $query .= " AND DATEDIFF(c.end_date, CURDATE()) BETWEEN 0 AND 29 AND c.status NOT IN ('Berakhir', 'Dihentikan')";
} elseif ($category === 'berakhir') {
    $query .= " AND (DATEDIFF(c.end_date, CURDATE()) < 0 OR c.status IN ('Berakhir', 'Dihentikan'))";
}

if (!empty($_GET['q'])) {
    $searchTerm = '%' . $_GET['q'] . '%';
    $query .= " AND (c.title LIKE '$searchTerm' OR c.registration_number LIKE '$searchTerm' OR p2.instance_name LIKE '$searchTerm')";
}

$query .= " ORDER BY days_left ASC";
if (empty($_GET['cat']) && empty($_GET['q'])) {
    $query .= " LIMIT 10"; // Only show top 10 if not filtering
}

try {
    $monitoring_list = $pdo->query($query)->fetchAll();
} catch (\PDOException $e) {
    $monitoring_list = [];
}

// 6. Recent Added
try {
    $recent_coops = $pdo->query("SELECT id, registration_number, title, type, created_at FROM cooperations ORDER BY created_at DESC LIMIT 5")->fetchAll();
} catch (\PDOException $e) {
    $recent_coops = [];
}
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <div>
        <h1 class="h2 mb-0">Dashboard Monitoring e-PAKAT</h1>
        <small class="text-muted">Pusat Data Administrasi & Pemantauan Kerja Sama Daerah</small>
    </div>
    <div class="btn-toolbar mb-2 mb-md-0">
        <a href="../kerjasama/form.php" class="btn btn-sm btn-primary">
            <i class="bi bi-plus-circle me-1"></i> Input Kerja Sama Baru
        </a>
    </div>
</div>

<!-- 6 STAT CARDS (Linked to Monitoring Filters) -->
<div class="row g-3 mb-4">
    <div class="col-md-2 col-sm-4 col-6">
        <a href="index.php" class="text-decoration-none">
            <div class="card text-white shadow-sm border-0 h-100 <?php echo $category === '' ? 'ring-2 ring-dark' : ''; ?>" style="background-color: #001f3f;">
                <div class="card-body p-3">
                    <div class="text-white-50 small">Total Kerja Sama</div>
                    <h3 class="mb-0 fw-bold"><?php echo $stats['total']; ?></h3>
                </div>
            </div>
        </a>
    </div>
    <div class="col-md-2 col-sm-4 col-6">
        <a href="../kerjasama/index.php" class="text-decoration-none">
            <div class="card text-dark bg-info shadow-sm border-0 h-100">
                <div class="card-body p-3">
                    <div class="text-dark-50 small">Dalam Proses</div>
                    <h3 class="mb-0 fw-bold"><?php echo $stats['proses']; ?></h3>
                </div>
            </div>
        </a>
    </div>
    <div class="col-md-2 col-sm-4 col-6">
        <a href="index.php?cat=aman" class="text-decoration-none">
            <div class="card text-white bg-success shadow-sm border-0 h-100 <?php echo $category === 'aman' ? 'ring-2 ring-dark' : ''; ?>">
                <div class="card-body p-3">
                    <div class="text-white-50 small">Aman (> 90 Hari)</div>
                    <h3 class="mb-0 fw-bold"><?php echo $stats['aman']; ?></h3>
                </div>
            </div>
        </a>
    </div>
    <div class="col-md-2 col-sm-4 col-6">
        <a href="index.php?cat=perhatian" class="text-decoration-none">
            <div class="card text-dark bg-warning shadow-sm border-0 h-100 <?php echo $category === 'perhatian' ? 'ring-2 ring-dark' : ''; ?>">
                <div class="card-body p-3">
                    <div class="text-dark-50 small">Perhatian (30-90 Hari)</div>
                    <h3 class="mb-0 fw-bold"><?php echo $stats['perhatian']; ?></h3>
                </div>
            </div>
        </a>
    </div>
    <div class="col-md-2 col-sm-4 col-6">
        <a href="index.php?cat=segera" class="text-decoration-none">
            <div class="card text-white bg-danger shadow-sm border-0 h-100 <?php echo $category === 'segera' ? 'ring-2 ring-dark' : ''; ?>">
                <div class="card-body p-3">
                    <div class="text-white-50 small">Segera Berakhir (< 30 Hari)</div>
                    <h3 class="mb-0 fw-bold"><?php echo $stats['segera']; ?></h3>
                </div>
            </div>
        </a>
    </div>
    <div class="col-md-2 col-sm-4 col-6">
        <a href="index.php?cat=berakhir" class="text-decoration-none">
            <div class="card text-white bg-dark shadow-sm border-0 h-100 <?php echo $category === 'berakhir' ? 'ring-2 ring-dark' : ''; ?>">
                <div class="card-body p-3">
                    <div class="text-white-50 small">Telah Berakhir (< 0 Hari)</div>
                    <h3 class="mb-0 fw-bold"><?php echo $stats['berakhir']; ?></h3>
                </div>
            </div>
        </a>
    </div>
</div>

<!-- CHARTS ROW -->
<div class="row g-4 mb-4">
    <!-- CHART 1: MoU vs PKS -->
    <div class="col-lg-4 col-md-6">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-header bg-light fw-bold">
                <i class="bi bi-pie-chart me-1"></i> Komposisi MoU vs PKS
            </div>
            <div class="card-body d-flex justify-content-center align-items-center">
                <div style="max-height: 240px; width: 100%;">
                    <canvas id="typeChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- CHART 2: Status Chart -->
    <div class="col-lg-4 col-md-6">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-header bg-light fw-bold">
                <i class="bi bi-bar-chart me-1"></i> Status Perkembangan
            </div>
            <div class="card-body">
                <div style="max-height: 240px; width: 100%;">
                    <canvas id="statusChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- CHART 3: Tren Tahun -->
    <div class="col-lg-4 col-md-12">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-header bg-light fw-bold">
                <i class="bi bi-graph-up me-1"></i> Tren Berdasarkan Tahun
            </div>
            <div class="card-body">
                <div style="max-height: 240px; width: 100%;">
                    <canvas id="yearChart"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- BOTTOM ROW: MONITORING TABLE & RECENT -->
<div class="row g-4">
    <!-- MONITORING LIST (Replaces small expiring list) -->
    <div class="col-lg-8">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-header bg-dark text-white d-flex justify-content-between align-items-center">
                <span class="fw-bold"><i class="bi bi-clock-history me-1"></i> Data Monitoring Masa Berlaku</span>
            </div>
            <div class="card-body p-0">
                <div class="p-2 bg-light border-bottom">
                    <form method="GET" action="" class="d-flex gap-2">
                        <input type="hidden" name="cat" value="<?php echo htmlspecialchars($category); ?>">
                        <input type="text" class="form-control form-control-sm" name="q" placeholder="Cari No. Registrasi, Judul, Mitra..." value="<?php echo htmlspecialchars($_GET['q'] ?? ''); ?>">
                        <button type="submit" class="btn btn-sm btn-primary"><i class="bi bi-search"></i></button>
                        <?php if (!empty($_GET['q']) || !empty($_GET['cat'])): ?>
                            <a href="index.php" class="btn btn-sm btn-outline-secondary">Reset</a>
                        <?php endif; ?>
                    </form>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 small">
                        <thead class="table-light">
                            <tr>
                                <th>No. Registrasi</th>
                                <th>Kerja Sama & Mitra</th>
                                <th>Sisa Waktu</th>
                                <th>Status Kategori</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($monitoring_list) > 0): ?>
                                <?php foreach ($monitoring_list as $row): ?>
                                <?php 
                                    $days = (int)$row['days_left'];
                                    if ($days < 0) {
                                        $badge_cat = '<span class="badge bg-dark">Berakhir</span>';
                                        $days_info = '<span class="text-danger fw-bold">' . abs($days) . ' hari lalu</span>';
                                    } elseif ($days < 30) {
                                        $badge_cat = '<span class="badge bg-danger">H-' . $days . '</span>';
                                        $days_info = '<span class="text-danger fw-bold">' . $days . ' hari lagi</span>';
                                    } elseif ($days <= 90) {
                                        $badge_cat = '<span class="badge bg-warning text-dark">H-' . $days . '</span>';
                                        $days_info = '<span class="text-warning fw-bold text-dark">' . $days . ' hari lagi</span>';
                                    } else {
                                        $badge_cat = '<span class="badge bg-success">Aman</span>';
                                        $days_info = '<span class="text-success fw-bold">' . $days . ' hari lagi</span>';
                                    }
                                ?>
                                <tr>
                                    <td>
                                        <a href="../kerjasama/detail.php?id=<?php echo $row['id']; ?>" class="fw-bold text-decoration-none">
                                            <?php echo htmlspecialchars($row['registration_number']); ?>
                                        </a>
                                    </td>
                                    <td>
                                        <div class="text-truncate" style="max-width: 200px;" title="<?php echo htmlspecialchars($row['title']); ?>">
                                            <?php echo htmlspecialchars($row['title']); ?>
                                        </div>
                                        <div class="text-muted"><i class="bi bi-building"></i> <?php echo htmlspecialchars($row['mitra_name'] ?: '-'); ?></div>
                                    </td>
                                    <td><?php echo $days_info; ?></td>
                                    <td><?php echo $badge_cat; ?></td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="4" class="text-center py-4 text-muted">
                                        <i class="bi bi-check2-circle text-success fs-3 d-block mb-1"></i>
                                        Tidak ada data monitoring yang sesuai filter.
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- RECENT ACTIVITY LOGS -->
    <div class="col-lg-4">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-header bg-secondary text-white d-flex justify-content-between align-items-center">
                <span class="fw-bold"><i class="bi bi-activity me-1"></i> Aktivitas Terkini</span>
                <?php if ($_SESSION['role'] === 'admin'): ?>
                <a href="../log/index.php" class="btn btn-sm btn-outline-light py-0">Audit Trail</a>
                <?php endif; ?>
            </div>
            <div class="card-body p-0">
                <ul class="list-group list-group-flush">
                <?php
                try {
                    $logs = $pdo->query("SELECT l.*, u.name FROM activity_logs l LEFT JOIN users u ON l.user_id = u.id ORDER BY l.created_at DESC LIMIT 8")->fetchAll();
                    if ($logs) {
                        foreach ($logs as $log) {
                            $name = $log['name'] ? htmlspecialchars($log['name']) : 'System';
                            echo "<li class='list-group-item'>";
                            echo "<div class='d-flex justify-content-between small text-muted'>";
                            echo "<span><strong>{$name}</strong></span>";
                            echo "<span>" . date('d M H:i', strtotime($log['created_at'])) . "</span>";
                            echo "</div>";
                            echo "<div class='small mt-1 text-dark'>" . htmlspecialchars($log['description']) . "</div>";
                            echo "</li>";
                        }
                    } else {
                        echo "<li class='list-group-item text-muted py-4 text-center'>Belum ada aktivitas tercatat.</li>";
                    }
                } catch (\PDOException $e) {
                    echo "<li class='list-group-item text-danger'>Gagal memuat log.</li>";
                }
                ?>
                </ul>
            </div>
        </div>
    </div>
</div>

<!-- SCRIPTS FOR CHART.JS -->
<script>
document.addEventListener("DOMContentLoaded", function () {
    // Type Chart (MoU vs PKS)
    new Chart(document.getElementById('typeChart'), {
        type: 'doughnut',
        data: {
            labels: ['MoU', 'PKS'],
            datasets: [{
                data: [<?php echo $stats['mou']; ?>, <?php echo $stats['pks']; ?>],
                backgroundColor: ['#001f3f', '#007bff']
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { position: 'bottom' }
            }
        }
    });

    // Status Chart
    new Chart(document.getElementById('statusChart'), {
        type: 'bar',
        data: {
            labels: <?php echo json_encode($status_labels); ?>,
            datasets: [{
                label: 'Jumlah',
                data: <?php echo json_encode($status_counts); ?>,
                backgroundColor: ['#6c757d', '#17a2b8', '#007bff', '#ffc107', '#28a745', '#fd7e14', '#dc3545']
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
        }
    });

    // Year Chart
    new Chart(document.getElementById('yearChart'), {
        type: 'line',
        data: {
            labels: <?php echo json_encode($years); ?>,
            datasets: [{
                label: 'Kerja Sama per Tahun',
                data: <?php echo json_encode($year_counts); ?>,
                borderColor: '#001f3f',
                backgroundColor: 'rgba(0, 31, 63, 0.1)',
                fill: true,
                tension: 0.3
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
        }
    });
});
</script>

<?php include '../../includes/footer.php'; ?>
