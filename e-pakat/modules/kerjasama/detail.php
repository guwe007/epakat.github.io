<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: ../../auth/login.php");
    exit();
}
require_once '../../config/db.php';

$base_url = '../..';
include '../../includes/header.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Handle direct file upload from detail page
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['extra_document']) && $_SESSION['role'] === 'admin') {
    $file = $_FILES['extra_document'];
    if ($file['error'] === UPLOAD_ERR_OK && $file['size'] <= 10485760) {
        $upload_dir = '../../uploads/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        $doc_type = trim($_POST['doc_type'] ?? 'Dokumen Pendukung');
        $filename = time() . '_' . preg_replace('/[^a-zA-Z0-9.\-_]/', '', $file['name']);
        $filepath = $upload_dir . $filename;
        if (move_uploaded_file($file['tmp_name'], $filepath)) {
            $stmt = $pdo->prepare("INSERT INTO documents (cooperation_id, file_name, file_path, file_type, file_size, uploaded_by) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$id, $file['name'], 'uploads/' . $filename, $doc_type, $file['size'], $_SESSION['user_id']]);
            
            $pdo->prepare("INSERT INTO activity_logs (user_id, action, description) VALUES (?, ?, ?)")
                ->execute([$_SESSION['user_id'], 'Upload', "Upload berkas {$file['name']} pada ID: $id"]);
            $upload_success = "Berkas berhasil diunggah.";
        }
    }
}

// Handle quick status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status']) && $_SESSION['role'] === 'admin') {
    $new_status = $_POST['new_status'];
    $status_notes = trim($_POST['status_notes'] ?? '');
    
    $stmt = $pdo->prepare("UPDATE cooperations SET status = ? WHERE id = ?");
    $stmt->execute([$new_status, $id]);

    $stmtHist = $pdo->prepare("INSERT INTO workflow_histories (cooperation_id, status, notes, created_by) VALUES (?, ?, ?, ?)");
    $stmtHist->execute([$id, $new_status, $status_notes ?: 'Status diperbarui', $_SESSION['user_id']]);

    $pdo->prepare("INSERT INTO activity_logs (user_id, action, description) VALUES (?, ?, ?)")
        ->execute([$_SESSION['user_id'], 'Update Status', "Mengubah status kerja sama ID #$id menjadi: $new_status"]);
    $status_success = "Status berhasil diperbarui.";
}

try {
    $stmt = $pdo->prepare("SELECT c.*, m.registration_number as ref_reg, m.title as ref_title FROM cooperations c LEFT JOIN cooperations m ON c.reference_id = m.id WHERE c.id = ?");
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    
    if (!$row) {
        echo "<div class='alert alert-danger mt-3'>Data tidak ditemukan.</div>";
        include '../../includes/footer.php';
        exit();
    }

    // Calculate days remaining
    $days_left = null;
    if ($row['end_date']) {
        $now = new DateTime();
        $end = new DateTime($row['end_date']);
        $interval = $now->diff($end);
        $days_left = (int)$interval->format('%r%a');
    }

    // Fetch parties
    $party1 = null;
    $party2 = null;
    $pStmt = $pdo->prepare("SELECT p.*, cp.party_type FROM parties p JOIN cooperation_parties cp ON p.id = cp.party_id WHERE cp.cooperation_id = ?");
    $pStmt->execute([$id]);
    while ($p = $pStmt->fetch()) {
        if ($p['party_type'] === 'Pihak Pertama') $party1 = $p;
        else if ($p['party_type'] === 'Pihak Kedua') $party2 = $p;
    }

    $docStmt = $pdo->prepare("SELECT d.*, u.name as uploader_name FROM documents d LEFT JOIN users u ON d.uploaded_by = u.id WHERE d.cooperation_id = ? ORDER BY d.created_at DESC");
    $docStmt->execute([$id]);
    $documents = $docStmt->fetchAll();

    $histStmt = $pdo->prepare("SELECT h.*, u.name FROM workflow_histories h LEFT JOIN users u ON h.created_by = u.id WHERE h.cooperation_id = ? ORDER BY h.created_at DESC");
    $histStmt->execute([$id]);
    $histories = $histStmt->fetchAll();

} catch (\PDOException $e) {
    die("Error database.");
}
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <div>
        <span class="badge bg-secondary"><?php echo htmlspecialchars($row['type']); ?></span>
        <h2 class="h3 d-inline-block ms-2 mb-0"><?php echo htmlspecialchars($row['title']); ?></h2>
        <div class="text-muted small mt-1">No. Registrasi: <strong><?php echo htmlspecialchars($row['registration_number']); ?></strong></div>
    </div>
    <div class="btn-toolbar gap-2 mb-2 mb-md-0">
        <a href="index.php" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left"></i> Kembali</a>
        <?php if ($_SESSION['role'] === 'admin'): ?>
            <a href="form.php?extend=<?php echo $row['id']; ?>" class="btn btn-sm btn-warning text-dark"><i class="bi bi-arrow-repeat"></i> Perpanjang</a>
            <a href="form.php?id=<?php echo $row['id']; ?>" class="btn btn-sm btn-primary"><i class="bi bi-pencil"></i> Edit</a>
        <?php endif; ?>
    </div>
</div>

<?php if (isset($upload_success)): ?>
    <div class="alert alert-success"><?php echo $upload_success; ?></div>
<?php endif; ?>
<?php if (isset($status_success)): ?>
    <div class="alert alert-success"><?php echo $status_success; ?></div>
<?php endif; ?>

<!-- STATUS & MONITORING ALERT -->
<div class="row mb-4">
    <div class="col-md-12">
        <div class="card bg-light border-0 shadow-sm">
            <div class="card-body d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div>
                    <strong>Status Saat Ini: </strong>
                    <?php 
                        $status_class = 'bg-info text-dark';
                        if ($row['status'] == 'Aktif') $status_class = 'bg-success';
                        else if ($row['status'] == 'Akan Berakhir') $status_class = 'bg-warning text-dark';
                        else if ($row['status'] == 'Berakhir' || $row['status'] == 'Dihentikan') $status_class = 'bg-danger';
                    ?>
                    <span class="badge <?php echo $status_class; ?> fs-6"><?php echo htmlspecialchars($row['status']); ?></span>
                </div>
                <div>
                    <strong>Masa Berlaku: </strong>
                    <?php if ($days_left !== null): ?>
                        <?php if ($days_left < 0): ?>
                            <span class="badge bg-danger fs-6"><i class="bi bi-exclamation-octagon"></i> Telah Berakhir (<?php echo abs($days_left); ?> hari lalu)</span>
                        <?php elseif ($days_left <= 30): ?>
                            <span class="badge bg-danger fs-6"><i class="bi bi-exclamation-triangle"></i> Segera Berakhir (<?php echo $days_left; ?> hari lagi)</span>
                        <?php elseif ($days_left <= 90): ?>
                            <span class="badge bg-warning text-dark fs-6"><i class="bi bi-clock-history"></i> Perhatian (<?php echo $days_left; ?> hari lagi)</span>
                        <?php else: ?>
                            <span class="badge bg-success fs-6"><i class="bi bi-check-circle"></i> Aman (<?php echo $days_left; ?> hari lagi)</span>
                        <?php endif; ?>
                    <?php else: ?>
                        <span class="badge bg-secondary">-</span>
                    <?php endif; ?>
                </div>
                <?php if ($_SESSION['role'] === 'admin'): ?>
                <div>
                    <button class="btn btn-sm btn-outline-dark" data-bs-toggle="modal" data-bs-target="#updateStatusModal">
                        <i class="bi bi-arrow-clockwise"></i> Ubah Status
                    </button>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <!-- LEFT COLUMN: DETAIL & PARTIES -->
    <div class="col-lg-8">
        <!-- DETAIL UTAMA -->
        <div class="card mb-4 shadow-sm border-0">
            <div class="card-header bg-primary text-white">
                <h6 class="mb-0"><i class="bi bi-file-text me-2"></i> Informasi Substansi Kerja Sama</h6>
            </div>
            <div class="card-body">
                <table class="table table-sm table-striped">
                    <tr><th width="35%">Nomor Dokumen Resmi</th><td>: <?php echo htmlspecialchars($row['document_number'] ?: '-'); ?></td></tr>
                    <tr><th>Bidang Kerja Sama</th><td>: <?php echo htmlspecialchars($row['field'] ?: '-'); ?></td></tr>
                    <tr><th>Tempat Penandatanganan</th><td>: <?php echo htmlspecialchars($row['signing_location'] ?: '-'); ?></td></tr>
                    <tr><th>Tanggal Penandatanganan</th><td>: <?php echo $row['signing_date'] ? date('d F Y', strtotime($row['signing_date'])) : '-'; ?></td></tr>
                    <tr><th>Masa Berlaku</th><td>: <?php echo $row['start_date'] ? date('d F Y', strtotime($row['start_date'])) : '-'; ?> s/d <?php echo $row['end_date'] ? date('d F Y', strtotime($row['end_date'])) : '-'; ?></td></tr>
                    <?php if ($row['ref_reg']): ?>
                    <tr><th>Referensi Induk (MoU)</th><td>: <a href="detail.php?id=<?php echo $row['reference_id']; ?>"><?php echo htmlspecialchars($row['ref_reg'] . ' - ' . $row['ref_title']); ?></a></td></tr>
                    <?php endif; ?>
                    <tr><th>Maksud & Tujuan</th><td>: <br><?php echo nl2br(htmlspecialchars($row['objectives'] ?: '-')); ?></td></tr>
                    <tr><th>Ruang Lingkup</th><td>: <br><?php echo nl2br(htmlspecialchars($row['scope'] ?: '-')); ?></td></tr>
                    <tr><th>Keterangan / Nilai Strategis</th><td>: <br><?php echo nl2br(htmlspecialchars($row['description'] ?: '-')); ?></td></tr>
                </table>
            </div>
        </div>

        <!-- DATA PIHAK -->
        <div class="row mb-4">
            <div class="col-md-6">
                <div class="card h-100 shadow-sm border-0">
                    <div class="card-header bg-secondary text-white">
                        <h6 class="mb-0"><i class="bi bi-building me-2"></i> Pihak Pertama (Pemerintah)</h6>
                    </div>
                    <div class="card-body small">
                        <strong>Instansi:</strong> <?php echo htmlspecialchars($party1['instance_name'] ?? 'Pemerintah Daerah'); ?><br>
                        <strong>Pejabat:</strong> <?php echo htmlspecialchars($party1['official_name'] ?? '-'); ?><br>
                        <strong>Jabatan:</strong> <?php echo htmlspecialchars($party1['position'] ?? '-'); ?><br>
                        <strong>Kontak:</strong> <?php echo htmlspecialchars($party1['phone'] ?? '-'); ?> | <?php echo htmlspecialchars($party1['email'] ?? '-'); ?><br>
                        <strong>Alamat:</strong> <?php echo nl2br(htmlspecialchars($party1['address'] ?? '-')); ?>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card h-100 shadow-sm border-0">
                    <div class="card-header bg-success text-white">
                        <h6 class="mb-0"><i class="bi bi-people me-2"></i> Pihak Kedua (Mitra)</h6>
                    </div>
                    <div class="card-body small">
                        <strong>Instansi:</strong> <?php echo htmlspecialchars($party2['instance_name'] ?? '-'); ?><br>
                        <strong>Pejabat:</strong> <?php echo htmlspecialchars($party2['official_name'] ?? '-'); ?><br>
                        <strong>Jabatan:</strong> <?php echo htmlspecialchars($party2['position'] ?? '-'); ?><br>
                        <strong>Kontak:</strong> <?php echo htmlspecialchars($party2['phone'] ?? '-'); ?> | <?php echo htmlspecialchars($party2['email'] ?? '-'); ?><br>
                        <strong>Alamat:</strong> <?php echo nl2br(htmlspecialchars($party2['address'] ?? '-')); ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- REPOSITORI DOKUMEN -->
        <div class="card mb-4 shadow-sm border-0">
            <div class="card-header bg-dark text-white d-flex justify-content-between align-items-center">
                <h6 class="mb-0"><i class="bi bi-folder-check me-2"></i> Berkas Dokumen Terkait</h6>
                <?php if ($_SESSION['role'] === 'admin'): ?>
                <button class="btn btn-sm btn-light" data-bs-toggle="modal" data-bs-target="#uploadModal">
                    <i class="bi bi-plus-circle"></i> Unggah Dokumen Baru
                </button>
                <?php endif; ?>
            </div>
            <div class="card-body">
                <?php if (count($documents) > 0): ?>
                    <div class="list-group list-group-flush">
                    <?php foreach ($documents as $doc): ?>
                        <div class="list-group-item d-flex justify-content-between align-items-center px-0">
                            <div>
                                <i class="bi bi-file-earmark-pdf text-danger fs-4 me-2"></i>
                                <strong><?php echo htmlspecialchars($doc['file_name']); ?></strong>
                                <span class="badge bg-light text-dark ms-2"><?php echo htmlspecialchars($doc['file_type'] ?: 'Dokumen'); ?></span>
                                <div class="text-muted small mt-1">
                                    Diunggah: <?php echo date('d M Y H:i', strtotime($doc['created_at'])); ?> 
                                    oleh <em><?php echo htmlspecialchars($doc['uploader_name'] ?? 'System'); ?></em>
                                    (<?php echo round($doc['file_size'] / 1024, 1); ?> KB)
                                </div>
                            </div>
                            <div>
                                <a href="<?php echo $base_url . '/' . htmlspecialchars($doc['file_path']); ?>" target="_blank" class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-download"></i> Unduh / Preview
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="text-muted mb-0">Belum ada berkas dokumen yang diunggah.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- RIGHT COLUMN: RIWAYAT STATUS -->
    <div class="col-lg-4">
        <div class="card mb-4 shadow-sm border-0">
            <div class="card-header bg-warning text-dark">
                <h6 class="mb-0"><i class="bi bi-clock-history me-2"></i> Riwayat Perubahan Status</h6>
            </div>
            <div class="card-body p-0">
                <ul class="list-group list-group-flush">
                    <?php if (count($histories) > 0): ?>
                        <?php foreach ($histories as $hist): ?>
                            <li class="list-group-item">
                                <small class="text-muted d-block"><?php echo date('d M Y H:i', strtotime($hist['created_at'])); ?></small>
                                <strong><?php echo htmlspecialchars($hist['status']); ?></strong>
                                <p class="mb-0 small text-muted"><?php echo htmlspecialchars($hist['notes']); ?></p>
                                <small class="text-secondary">Oleh: <?php echo htmlspecialchars($hist['name'] ?? 'System'); ?></small>
                            </li>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <li class="list-group-item text-muted">Belum ada riwayat.</li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </div>
</div>

<!-- MODAL UPDATE STATUS -->
<div class="modal fade" id="updateStatusModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" action="" class="modal-content">
            <input type="hidden" name="update_status" value="1">
            <div class="modal-header">
                <h5 class="modal-title">Ubah Status Perkembangan</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label">Pilih Status Baru</label>
                    <select name="new_status" class="form-select" required>
                        <option value="Baru Diusulkan" <?php echo $row['status'] == 'Baru Diusulkan' ? 'selected' : ''; ?>>Baru Diusulkan</option>
                        <option value="Proses Pembahasan" <?php echo $row['status'] == 'Proses Pembahasan' ? 'selected' : ''; ?>>Proses Pembahasan</option>
                        <option value="Peninjauan" <?php echo $row['status'] == 'Peninjauan' ? 'selected' : ''; ?>>Peninjauan</option>
                        <option value="Menunggu Penandatanganan" <?php echo $row['status'] == 'Menunggu Penandatanganan' ? 'selected' : ''; ?>>Menunggu Penandatanganan</option>
                        <option value="Aktif" <?php echo $row['status'] == 'Aktif' ? 'selected' : ''; ?>>Aktif</option>
                        <option value="Akan Berakhir" <?php echo $row['status'] == 'Akan Berakhir' ? 'selected' : ''; ?>>Akan Berakhir</option>
                        <option value="Berakhir" <?php echo $row['status'] == 'Berakhir' ? 'selected' : ''; ?>>Berakhir</option>
                        <option value="Dihentikan" <?php echo $row['status'] == 'Dihentikan' ? 'selected' : ''; ?>>Dihentikan</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label">Catatan Perkembangan</label>
                    <textarea name="status_notes" class="form-control" rows="3" placeholder="Contoh: Pembahasan draf pasal telah disetujui kedua belah pihak."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                <button type="submit" class="btn btn-primary">Simpan Status</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL UPLOAD DOKUMEN -->
<div class="modal fade" id="uploadModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" action="" enctype="multipart/form-data" class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Unggah Berkas Baru</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label">Kategori Dokumen</label>
                    <select name="doc_type" class="form-select" required>
                        <option value="Draft MoU / PKS">Draft MoU / PKS</option>
                        <option value="Dokumen Final (Bertandatangan)">Dokumen Final (Bertandatangan)</option>
                        <option value="Surat Permohonan">Surat Permohonan</option>
                        <option value="Telaahan Staf">Telaahan Staf</option>
                        <option value="Berita Acara">Berita Acara</option>
                        <option value="Lampiran Pendukung">Lampiran Pendukung</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label">Pilih File (PDF, DOCX, XLSX, JPG - Max 10MB)</label>
                    <input type="file" name="extra_document" class="form-control" required accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                <button type="submit" class="btn btn-primary">Unggah</button>
            </div>
        </form>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>
