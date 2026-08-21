<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../../auth/login.php");
    exit();
}
require_once '../../config/db.php';

$base_url = '../..';
include '../../includes/header.php';

// Filter by action
$action_filter = $_GET['action'] ?? '';
$where = [];
$params = [];

if (!empty($action_filter)) {
    $where[] = "l.action = ?";
    $params[] = $action_filter;
}

$query = "SELECT l.*, u.name as user_fullname, u.username 
          FROM activity_logs l 
          LEFT JOIN users u ON l.user_id = u.id";

if ($where) {
    $query .= " WHERE " . implode(" AND ", $where);
}
$query .= " ORDER BY l.created_at DESC LIMIT 100";

try {
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $logs = $stmt->fetchAll();
} catch (\PDOException $e) {
    $logs = [];
}
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2"><i class="bi bi-card-checklist text-primary me-2"></i> Log Aktivitas Sistem (Audit Trail)</h1>
</div>

<div class="card mb-4 shadow-sm border-0">
    <div class="card-body">
        <form method="GET" action="" class="row g-3 align-items-center">
            <div class="col-md-4">
                <label class="form-label small fw-bold">Filter Jenis Aksi:</label>
                <select name="action" class="form-select" onchange="this.form.submit()">
                    <option value="">Semua Aksi</option>
                    <option value="Login" <?php echo $action_filter === 'Login' ? 'selected' : ''; ?>>Login</option>
                    <option value="Logout" <?php echo $action_filter === 'Logout' ? 'selected' : ''; ?>>Logout</option>
                    <option value="Tambah" <?php echo $action_filter === 'Tambah' ? 'selected' : ''; ?>>Tambah Data</option>
                    <option value="Edit" <?php echo $action_filter === 'Edit' ? 'selected' : ''; ?>>Ubah Data</option>
                    <option value="Hapus" <?php echo $action_filter === 'Hapus' ? 'selected' : ''; ?>>Hapus Data</option>
                    <option value="Upload" <?php echo $action_filter === 'Upload' ? 'selected' : ''; ?>>Upload Berkas</option>
                    <option value="Update Status" <?php echo $action_filter === 'Update Status' ? 'selected' : ''; ?>>Perubahan Status</option>
                </select>
            </div>
            <div class="col-md-2 mt-auto">
                <a href="index.php" class="btn btn-outline-secondary w-100">Reset Filter</a>
            </div>
        </form>
    </div>
</div>

<div class="table-responsive bg-white shadow-sm rounded">
    <table class="table table-hover align-middle mb-0">
        <thead class="table-dark" style="background-color: #001f3f;">
            <tr>
                <th class="py-3" width="20%">Waktu & Tanggal</th>
                <th width="20%">Pengguna</th>
                <th width="15%">Aksi</th>
                <th>Deskripsi Aktivitas</th>
            </tr>
        </thead>
        <tbody>
            <?php if (count($logs) > 0): ?>
                <?php foreach ($logs as $row): ?>
                <?php 
                    $badge_class = 'bg-secondary';
                    if ($row['action'] === 'Login') $badge_class = 'bg-info text-dark';
                    elseif ($row['action'] === 'Logout') $badge_class = 'bg-dark';
                    elseif ($row['action'] === 'Tambah' || $row['action'] === 'Upload') $badge_class = 'bg-success';
                    elseif ($row['action'] === 'Edit' || $row['action'] === 'Update Status') $badge_class = 'bg-warning text-dark';
                    elseif ($row['action'] === 'Hapus' || $row['action'] === 'Hapus Data') $badge_class = 'bg-danger';
                ?>
                <tr>
                    <td>
                        <i class="bi bi-clock me-1 text-muted"></i>
                        <?php echo date('d M Y, H:i:s', strtotime($row['created_at'])); ?>
                    </td>
                    <td>
                        <strong><?php echo htmlspecialchars($row['user_fullname'] ?? 'System'); ?></strong>
                        <?php if ($row['username']): ?>
                            <small class="text-muted d-block">@<?php echo htmlspecialchars($row['username']); ?></small>
                        <?php endif; ?>
                    </td>
                    <td><span class="badge <?php echo $badge_class; ?>"><?php echo htmlspecialchars($row['action']); ?></span></td>
                    <td><?php echo htmlspecialchars($row['description']); ?></td>
                </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="4" class="text-center py-4 text-muted">Belum ada catatan log aktivitas.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php include '../../includes/footer.php'; ?>
