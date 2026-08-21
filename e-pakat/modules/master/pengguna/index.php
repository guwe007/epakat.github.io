<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../../../auth/login.php");
    exit();
}
require_once '../../../config/db.php';

$base_url = '../../..';
include '../../../includes/header.php';

// Handle user deletion (or deactivation)
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    // Prevent deleting oneself
    if ($id !== $_SESSION['user_id']) {
        try {
            $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$id]);
            $success_msg = "Pengguna berhasil dihapus.";
        } catch (\PDOException $e) {
            $error_msg = "Gagal menghapus pengguna. Pengguna mungkin memiliki data terkait.";
        }
    } else {
        $error_msg = "Anda tidak dapat menghapus akun Anda sendiri.";
    }
}

// Fetch all users
try {
    $stmt = $pdo->query("SELECT * FROM users ORDER BY name ASC");
    $users = $stmt->fetchAll();
} catch (\PDOException $e) {
    $users = [];
    $error_msg = "Gagal mengambil data pengguna.";
}
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">Manajemen Pengguna</h1>
    <div class="btn-toolbar mb-2 mb-md-0">
        <a href="../index.php" class="btn btn-sm btn-outline-secondary me-2">
            <i class="bi bi-arrow-left"></i> Kembali ke Master
        </a>
        <a href="form.php" class="btn btn-sm btn-primary">
            <i class="bi bi-person-plus"></i> Tambah Pengguna
        </a>
    </div>
</div>

<?php if (isset($success_msg)): ?>
    <div class="alert alert-success"><?php echo $success_msg; ?></div>
<?php endif; ?>
<?php if (isset($error_msg)): ?>
    <div class="alert alert-danger"><?php echo $error_msg; ?></div>
<?php endif; ?>

<div class="table-responsive bg-white shadow-sm rounded">
    <table class="table table-hover align-middle mb-0">
        <thead class="table-dark" style="background-color: #001f3f;">
            <tr>
                <th class="py-3">Nama</th>
                <th>Username</th>
                <th>Email</th>
                <th>Role</th>
                <th>Status</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            <?php if (count($users) > 0): ?>
                <?php foreach ($users as $row): ?>
                <tr>
                    <td><strong><?php echo htmlspecialchars($row['name']); ?></strong></td>
                    <td><?php echo htmlspecialchars($row['username']); ?></td>
                    <td><?php echo htmlspecialchars($row['email']); ?></td>
                    <td>
                        <?php if ($row['role'] === 'admin'): ?>
                            <span class="badge bg-primary">Admin</span>
                        <?php else: ?>
                            <span class="badge bg-secondary">Viewer</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($row['status'] === 'active'): ?>
                            <span class="badge bg-success">Aktif</span>
                        <?php else: ?>
                            <span class="badge bg-danger">Nonaktif</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <a href="form.php?id=<?php echo $row['id']; ?>" class="btn btn-sm btn-primary" title="Edit"><i class="bi bi-pencil"></i></a>
                        <?php if ($row['id'] !== $_SESSION['user_id']): ?>
                            <a href="index.php?delete=<?php echo $row['id']; ?>" class="btn btn-sm btn-danger" title="Hapus" onclick="return confirm('Yakin ingin menghapus pengguna ini?');"><i class="bi bi-trash"></i></a>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="6" class="text-center py-4 text-muted">Tidak ada pengguna.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php include '../../../includes/footer.php'; ?>
