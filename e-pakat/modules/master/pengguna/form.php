<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../../../auth/login.php");
    exit();
}
require_once '../../../config/db.php';

$base_url = '../../..';
include '../../../includes/header.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$row = [
    'name' => '',
    'username' => '',
    'email' => '',
    'role' => 'viewer',
    'status' => 'active'
];

if ($id > 0) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$id]);
        $data = $stmt->fetch();
        if ($data) {
            $row = $data;
        } else {
            echo "<div class='alert alert-danger'>Pengguna tidak ditemukan.</div>";
            include '../../../includes/footer.php';
            exit();
        }
    } catch (\PDOException $e) {
        echo "<div class='alert alert-danger'>Error database.</div>";
    }
}
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2"><?php echo $id > 0 ? 'Edit' : 'Tambah'; ?> Pengguna</h1>
    <a href="index.php" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left"></i> Kembali</a>
</div>

<div class="card shadow-sm border-0 mb-4">
    <div class="card-body">
        <form action="save.php" method="POST">
            <input type="hidden" name="id" value="<?php echo $id; ?>">
            
            <div class="row mb-3">
                <div class="col-md-6">
                    <label class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-control" value="<?php echo htmlspecialchars($row['name']); ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Email <span class="text-danger">*</span></label>
                    <input type="email" name="email" class="form-control" value="<?php echo htmlspecialchars($row['email']); ?>" required>
                </div>
            </div>

            <div class="row mb-3">
                <div class="col-md-6">
                    <label class="form-label">Username <span class="text-danger">*</span></label>
                    <input type="text" name="username" class="form-control" value="<?php echo htmlspecialchars($row['username']); ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Password <?php echo $id > 0 ? '<small class="text-muted">(Kosongkan jika tidak ingin diubah)</small>' : '<span class="text-danger">*</span>'; ?></label>
                    <input type="password" name="password" class="form-control" <?php echo $id == 0 ? 'required' : ''; ?>>
                </div>
            </div>

            <div class="row mb-4">
                <div class="col-md-6">
                    <label class="form-label">Role <span class="text-danger">*</span></label>
                    <select name="role" class="form-select" required>
                        <option value="viewer" <?php echo $row['role'] == 'viewer' ? 'selected' : ''; ?>>Viewer</option>
                        <option value="admin" <?php echo $row['role'] == 'admin' ? 'selected' : ''; ?>>Admin</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Status <span class="text-danger">*</span></label>
                    <select name="status" class="form-select" required>
                        <option value="active" <?php echo $row['status'] == 'active' ? 'selected' : ''; ?>>Aktif</option>
                        <option value="inactive" <?php echo $row['status'] == 'inactive' ? 'selected' : ''; ?>>Nonaktif</option>
                    </select>
                </div>
            </div>

            <hr class="my-4">
            <button type="submit" class="btn btn-success" style="background-color: #001f3f; border-color: #001f3f;"><i class="bi bi-save"></i> Simpan Pengguna</button>
            <a href="index.php" class="btn btn-secondary">Batal</a>
        </form>
    </div>
</div>

<?php include '../../../includes/footer.php'; ?>
