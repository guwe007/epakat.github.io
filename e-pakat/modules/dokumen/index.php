<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: ../../auth/login.php");
    exit();
}
require_once '../../config/db.php';

$base_url = '../..';
include '../../includes/header.php';

// Handle document deletion
if (isset($_GET['delete']) && $_SESSION['role'] === 'admin') {
    $doc_id = (int)$_GET['delete'];
    try {
        $stmt = $pdo->prepare("SELECT * FROM documents WHERE id = ?");
        $stmt->execute([$doc_id]);
        $doc = $stmt->fetch();
        if ($doc) {
            $file_on_disk = '../../' . $doc['file_path'];
            if (file_exists($file_on_disk)) {
                unlink($file_on_disk);
            }
            $pdo->prepare("DELETE FROM documents WHERE id = ?")->execute([$doc_id]);
            $pdo->prepare("INSERT INTO activity_logs (user_id, action, description) VALUES (?, ?, ?)")
                ->execute([$_SESSION['user_id'], 'Hapus Dokumen', "Menghapus dokumen: {$doc['file_name']}"]);
            $success_msg = "Dokumen berhasil dihapus.";
        }
    } catch (\PDOException $e) {
        $error_msg = "Gagal menghapus dokumen.";
    }
}

// Filter and Search
$where = [];
$params = [];

if (!empty($_GET['q'])) {
    $where[] = "(d.file_name LIKE ? OR c.title LIKE ? OR c.registration_number LIKE ?)";
    $searchTerm = '%' . $_GET['q'] . '%';
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $params[] = $searchTerm;
}
if (!empty($_GET['file_type'])) {
    $where[] = "d.file_type = ?";
    $params[] = $_GET['file_type'];
}

$query = "SELECT d.*, c.title as coop_title, c.registration_number, c.type as coop_type, u.name as uploader_name 
          FROM documents d 
          JOIN cooperations c ON d.cooperation_id = c.id 
          LEFT JOIN users u ON d.uploaded_by = u.id";

if ($where) {
    $query .= " WHERE " . implode(" AND ", $where);
}
$query .= " ORDER BY d.created_at DESC";

try {
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $documents = $stmt->fetchAll();
} catch (\PDOException $e) {
    $documents = [];
    $error_msg = "Gagal memuat dokumen: " . $e->getMessage();
}
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2"><i class="bi bi-folder2-open me-2 text-primary"></i> Repositori Dokumen Digital</h1>
</div>

<?php if (isset($success_msg)): ?>
    <div class="alert alert-success"><?php echo $success_msg; ?></div>
<?php endif; ?>
<?php if (isset($error_msg)): ?>
    <div class="alert alert-danger"><?php echo $error_msg; ?></div>
<?php endif; ?>

<div class="card mb-4 shadow-sm border-0">
    <div class="card-body">
        <form method="GET" action="" class="row g-3">
            <div class="col-md-6">
                <input type="text" class="form-control" name="q" placeholder="Cari nama berkas, judul kerja sama, no. reg..." value="<?php echo htmlspecialchars($_GET['q'] ?? ''); ?>">
            </div>
            <div class="col-md-4">
                <select name="file_type" class="form-select">
                    <option value="">Semua Kategori Dokumen</option>
                    <option value="Draft Dokumen" <?php echo (isset($_GET['file_type']) && $_GET['file_type'] == 'Draft Dokumen') ? 'selected' : ''; ?>>Draft Dokumen</option>
                    <option value="Dokumen Final (Bertandatangan)" <?php echo (isset($_GET['file_type']) && $_GET['file_type'] == 'Dokumen Final (Bertandatangan)') ? 'selected' : ''; ?>>Dokumen Final (Bertandatangan)</option>
                    <option value="Surat Permohonan" <?php echo (isset($_GET['file_type']) && $_GET['file_type'] == 'Surat Permohonan') ? 'selected' : ''; ?>>Surat Permohonan</option>
                    <option value="Telaahan Staf" <?php echo (isset($_GET['file_type']) && $_GET['file_type'] == 'Telaahan Staf') ? 'selected' : ''; ?>>Telaahan Staf</option>
                    <option value="Berita Acara" <?php echo (isset($_GET['file_type']) && $_GET['file_type'] == 'Berita Acara') ? 'selected' : ''; ?>>Berita Acara</option>
                    <option value="Lampiran Pendukung" <?php echo (isset($_GET['file_type']) && $_GET['file_type'] == 'Lampiran Pendukung') ? 'selected' : ''; ?>>Lampiran Pendukung</option>
                </select>
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-primary w-100" style="background-color: #001f3f;"><i class="bi bi-search"></i> Filter</button>
            </div>
        </form>
    </div>
</div>

<div class="table-responsive bg-white shadow-sm rounded">
    <table class="table table-hover align-middle mb-0">
        <thead class="table-dark" style="background-color: #001f3f;">
            <tr>
                <th class="py-3">Nama Berkas</th>
                <th>Kategori</th>
                <th>Kerja Sama Terkait</th>
                <th>Ukuran</th>
                <th>Pengunggah & Waktu</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            <?php if (count($documents) > 0): ?>
                <?php foreach ($documents as $doc): ?>
                <tr>
                    <td>
                        <i class="bi bi-file-earmark-pdf text-danger fs-5 me-1"></i>
                        <strong><?php echo htmlspecialchars($doc['file_name']); ?></strong>
                    </td>
                    <td>
                        <span class="badge bg-secondary"><?php echo htmlspecialchars($doc['file_type'] ?: 'Dokumen'); ?></span>
                    </td>
                    <td>
                        <a href="../kerjasama/detail.php?id=<?php echo $doc['cooperation_id']; ?>" class="text-decoration-none">
                            <span class="badge bg-info text-dark"><?php echo htmlspecialchars($doc['coop_type']); ?></span>
                            <?php echo htmlspecialchars($doc['registration_number']); ?> - <?php echo htmlspecialchars($doc['coop_title']); ?>
                        </a>
                    </td>
                    <td><?php echo round($doc['file_size'] / 1024, 1); ?> KB</td>
                    <td>
                        <small class="d-block text-dark"><?php echo htmlspecialchars($doc['uploader_name'] ?? 'System'); ?></small>
                        <small class="text-muted"><?php echo date('d M Y H:i', strtotime($doc['created_at'])); ?></small>
                    </td>
                    <td>
                        <a href="<?php echo $base_url . '/' . htmlspecialchars($doc['file_path']); ?>" target="_blank" class="btn btn-sm btn-outline-primary" title="Download">
                            <i class="bi bi-download"></i>
                        </a>
                        <?php if ($_SESSION['role'] === 'admin'): ?>
                        <a href="index.php?delete=<?php echo $doc['id']; ?>" class="btn btn-sm btn-outline-danger" title="Hapus" onclick="return confirm('Apakah Anda yakin ingin menghapus berkas ini?');">
                            <i class="bi bi-trash"></i>
                        </a>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="6" class="text-center py-4 text-muted">Belum ada dokumen yang sesuai.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php include '../../includes/footer.php'; ?>
