<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: ../../auth/login.php");
    exit();
}
require_once '../../config/db.php';

$base_url = '../..';
include '../../includes/header.php';

// Handle delete
if (isset($_GET['delete']) && $_SESSION['role'] === 'admin') {
    $id = (int)$_GET['delete'];
    try {
        $pdo->prepare("DELETE FROM cooperations WHERE id = ?")->execute([$id]);
        
        $logStmt = $pdo->prepare("INSERT INTO activity_logs (user_id, action, description) VALUES (?, ?, ?)");
        $logStmt->execute([$_SESSION['user_id'], 'Hapus Data', "Menghapus data kerja sama ID: $id"]);
        
        $success_msg = "Data berhasil dihapus.";
    } catch (\PDOException $e) {
        $error_msg = "Gagal menghapus data. Pastikan tidak ada data terkait.";
    }
}

// Search and filter
$where = [];
$params = [];
$query_string = "SELECT * FROM cooperations";

if (!empty($_GET['q'])) {
    $where[] = "(title LIKE ? OR registration_number LIKE ?)";
    $params[] = '%' . $_GET['q'] . '%';
    $params[] = '%' . $_GET['q'] . '%';
}
if (!empty($_GET['type'])) {
    $where[] = "type = ?";
    $params[] = $_GET['type'];
}
if (!empty($_GET['status'])) {
    $where[] = "status = ?";
    $params[] = $_GET['status'];
}

if ($where) {
    $query_string .= " WHERE " . implode(" AND ", $where);
}
$query_string .= " ORDER BY created_at DESC";

try {
    $stmt = $pdo->prepare($query_string);
    $stmt->execute($params);
    $cooperations = $stmt->fetchAll();
} catch (\PDOException $e) {
    $cooperations = [];
    $error_msg = "Gagal mengambil data dari database.";
}
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">Data Kerja Sama</h1>
    <?php if ($_SESSION['role'] === 'admin'): ?>
    <div class="btn-toolbar mb-2 mb-md-0">
        <a href="form.php" class="btn btn-sm btn-primary">
            <i class="bi bi-plus-lg"></i> Tambah Data
        </a>
    </div>
    <?php endif; ?>
</div>

<?php if (isset($success_msg)): ?>
    <div class="alert alert-success"><?php echo $success_msg; ?></div>
<?php endif; ?>
<?php if (isset($error_msg)): ?>
    <div class="alert alert-danger"><?php echo $error_msg; ?></div>
<?php endif; ?>

<div class="card mb-4 shadow-sm border-0">
    <div class="card-body">
        <form method="GET" action="index.php" class="row g-3">
            <div class="col-md-4">
                <input type="text" class="form-control" name="q" placeholder="Cari Judul / No. Registrasi..." value="<?php echo htmlspecialchars($_GET['q'] ?? ''); ?>">
            </div>
            <div class="col-md-3">
                <select name="type" class="form-select">
                    <option value="">Semua Jenis</option>
                    <option value="MoU" <?php echo (isset($_GET['type']) && $_GET['type'] == 'MoU') ? 'selected' : ''; ?>>MoU</option>
                    <option value="PKS" <?php echo (isset($_GET['type']) && $_GET['type'] == 'PKS') ? 'selected' : ''; ?>>PKS</option>
                </select>
            </div>
            <div class="col-md-3">
                <select name="status" class="form-select">
                    <option value="">Semua Status</option>
                    <option value="Baru Diusulkan" <?php echo (isset($_GET['status']) && $_GET['status'] == 'Baru Diusulkan') ? 'selected' : ''; ?>>Baru Diusulkan</option>
                    <option value="Proses Pembahasan" <?php echo (isset($_GET['status']) && $_GET['status'] == 'Proses Pembahasan') ? 'selected' : ''; ?>>Proses Pembahasan</option>
                    <option value="Peninjauan" <?php echo (isset($_GET['status']) && $_GET['status'] == 'Peninjauan') ? 'selected' : ''; ?>>Peninjauan</option>
                    <option value="Menunggu Penandatanganan" <?php echo (isset($_GET['status']) && $_GET['status'] == 'Menunggu Penandatanganan') ? 'selected' : ''; ?>>Menunggu Penandatanganan</option>
                    <option value="Aktif" <?php echo (isset($_GET['status']) && $_GET['status'] == 'Aktif') ? 'selected' : ''; ?>>Aktif</option>
                    <option value="Akan Berakhir" <?php echo (isset($_GET['status']) && $_GET['status'] == 'Akan Berakhir') ? 'selected' : ''; ?>>Akan Berakhir</option>
                    <option value="Berakhir" <?php echo (isset($_GET['status']) && $_GET['status'] == 'Berakhir') ? 'selected' : ''; ?>>Berakhir</option>
                    <option value="Dihentikan" <?php echo (isset($_GET['status']) && $_GET['status'] == 'Dihentikan') ? 'selected' : ''; ?>>Dihentikan</option>
                </select>
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-outline-secondary w-100"><i class="bi bi-search"></i> Cari</button>
            </div>
        </form>
    </div>
</div>

<div class="table-responsive bg-white shadow-sm rounded">
    <table class="table table-hover align-middle mb-0">
        <thead class="table-dark" style="background-color: #001f3f;">
            <tr>
                <th class="py-3">No. Registrasi</th>
                <th>Jenis</th>
                <th>Judul Kerja Sama</th>
                <th>Masa Berlaku</th>
                <th>Status</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            <?php if (count($cooperations) > 0): ?>
                <?php foreach ($cooperations as $row): ?>
                <tr>
                    <td><?php echo htmlspecialchars($row['registration_number']); ?></td>
                    <td><span class="badge bg-secondary"><?php echo htmlspecialchars($row['type']); ?></span></td>
                    <td><strong><?php echo htmlspecialchars($row['title']); ?></strong></td>
                    <td>
                        <?php 
                        if ($row['start_date'] && $row['end_date']) {
                            echo htmlspecialchars(date('d M Y', strtotime($row['start_date']))) . ' - <br>' . htmlspecialchars(date('d M Y', strtotime($row['end_date'])));
                        } else {
                            echo '-';
                        }
                        ?>
                    </td>
                    <td>
                        <?php 
                            $status_class = 'bg-info text-dark';
                            if ($row['status'] == 'Aktif') $status_class = 'bg-success';
                            else if ($row['status'] == 'Akan Berakhir') $status_class = 'bg-warning text-dark';
                            else if ($row['status'] == 'Berakhir' || $row['status'] == 'Dihentikan') $status_class = 'bg-danger';
                        ?>
                        <span class="badge <?php echo $status_class; ?>"><?php echo htmlspecialchars($row['status']); ?></span>
                    </td>
                    <td>
                        <a href="detail.php?id=<?php echo $row['id']; ?>" class="btn btn-sm btn-info text-white" title="Detail"><i class="bi bi-eye"></i></a>
                        <?php if ($_SESSION['role'] === 'admin'): ?>
                        <a href="form.php?id=<?php echo $row['id']; ?>" class="btn btn-sm btn-primary" title="Edit"><i class="bi bi-pencil"></i></a>
                        <a href="index.php?delete=<?php echo $row['id']; ?>" class="btn btn-sm btn-danger" title="Hapus" onclick="return confirm('Apakah Anda yakin ingin menghapus data ini?');"><i class="bi bi-trash"></i></a>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="6" class="text-center py-4 text-muted">Tidak ada data ditemukan.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php include '../../includes/footer.php'; ?>
