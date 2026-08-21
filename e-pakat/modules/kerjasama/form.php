<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit();
}
require_once '../../config/db.php';

$base_url = '../..';
include '../../includes/header.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$extend_id = isset($_GET['extend']) ? (int)$_GET['extend'] : 0;

$row = [
    'registration_number' => 'KS-' . date('Y') . '-' . sprintf('%05d', rand(10, 999)),
    'document_number' => '',
    'title' => '',
    'type' => 'MoU',
    'status' => 'Baru Diusulkan',
    'field' => '',
    'signing_date' => '',
    'signing_location' => '',
    'start_date' => date('Y-m-d'),
    'end_date' => date('Y-m-d', strtotime('+1 year')),
    'objectives' => '',
    'scope' => '',
    'strategic_value' => '',
    'description' => '',
    'reference_id' => ''
];

$party1 = [
    'instance_name' => 'Pemerintah Daerah',
    'instance_type' => 'Pemerintah',
    'official_name' => '',
    'position' => 'Bupati / Sekretaris Daerah',
    'address' => '',
    'phone' => '',
    'email' => ''
];

$party2 = [
    'instance_name' => '',
    'instance_type' => 'Swasta / Universitas / Lembaga',
    'official_name' => '',
    'position' => 'Pimpinan / Direktur / Rektor',
    'address' => '',
    'phone' => '',
    'email' => ''
];

// Fetch list of MoU for Reference dropdown (PKS referencing MoU)
try {
    $mouList = $pdo->query("SELECT id, registration_number, title FROM cooperations WHERE type = 'MoU' ORDER BY title ASC")->fetchAll();
} catch (\PDOException $e) {
    $mouList = [];
}

// If extending previous cooperation
if ($extend_id > 0) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM cooperations WHERE id = ?");
        $stmt->execute([$extend_id]);
        $old = $stmt->fetch();
        if ($old) {
            $row['title'] = 'Perpanjangan - ' . $old['title'];
            $row['type'] = $old['type'];
            $row['field'] = $old['field'];
            $row['reference_id'] = $old['id'];
            $row['start_date'] = $old['end_date'] ? date('Y-m-d', strtotime($old['end_date'] . ' +1 day')) : date('Y-m-d');
            $row['end_date'] = date('Y-m-d', strtotime($row['start_date'] . ' +1 year'));
            $row['scope'] = $old['scope'];
            $row['description'] = 'Perpanjangan dari kerja sama no: ' . $old['registration_number'];

            // Fetch parties
            $pStmt = $pdo->prepare("SELECT p.*, cp.party_type FROM parties p JOIN cooperation_parties cp ON p.id = cp.party_id WHERE cp.cooperation_id = ?");
            $pStmt->execute([$extend_id]);
            while ($p = $pStmt->fetch()) {
                if ($p['party_type'] === 'Pihak Pertama') $party1 = $p;
                else if ($p['party_type'] === 'Pihak Kedua') $party2 = $p;
            }
        }
    } catch (\PDOException $e) {}
}

if ($id > 0) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM cooperations WHERE id = ?");
        $stmt->execute([$id]);
        $data = $stmt->fetch();
        if ($data) {
            $row = $data;

            // Fetch parties
            $pStmt = $pdo->prepare("SELECT p.*, cp.party_type FROM parties p JOIN cooperation_parties cp ON p.id = cp.party_id WHERE cp.cooperation_id = ?");
            $pStmt->execute([$id]);
            while ($p = $pStmt->fetch()) {
                if ($p['party_type'] === 'Pihak Pertama') $party1 = $p;
                else if ($p['party_type'] === 'Pihak Kedua') $party2 = $p;
            }
        } else {
            echo "<div class='alert alert-danger mt-3'>Data tidak ditemukan.</div>";
            include '../../includes/footer.php';
            exit();
        }
    } catch (\PDOException $e) {
        echo "<div class='alert alert-danger mt-3'>Error database.</div>";
    }
}
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2"><?php echo $id > 0 ? 'Edit' : ($extend_id > 0 ? 'Perpanjang' : 'Tambah'); ?> Data Kerja Sama</h1>
    <a href="index.php" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left"></i> Kembali</a>
</div>

<form action="save.php" method="POST" enctype="multipart/form-data">
    <input type="hidden" name="id" value="<?php echo $id; ?>">
    <input type="hidden" name="extend_id" value="<?php echo $extend_id; ?>">

    <!-- 1. IDENTITAS KERJA SAMA -->
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-header bg-primary text-white">
            <h5 class="mb-0"><i class="bi bi-info-circle me-2"></i> 1. Identitas Kerja Sama</h5>
        </div>
        <div class="card-body">
            <div class="row mb-3">
                <div class="col-md-6">
                    <label class="form-label">Nomor Registrasi Internal <span class="text-danger">*</span></label>
                    <input type="text" name="registration_number" class="form-control" value="<?php echo htmlspecialchars($row['registration_number']); ?>" required>
                    <div class="form-text">Format standar: KS-YYYY-XXXXX</div>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Nomor Dokumen Resmi</label>
                    <input type="text" name="document_number" class="form-control" value="<?php echo htmlspecialchars($row['document_number']); ?>" placeholder="Contoh: 100.3.7/123/SETDA/2026">
                </div>
            </div>
            
            <div class="mb-3">
                <label class="form-label">Judul Kerja Sama <span class="text-danger">*</span></label>
                <input type="text" name="title" class="form-control" value="<?php echo htmlspecialchars($row['title']); ?>" required placeholder="Contoh: Pengembangan Pelayanan Publik Berbasis Digital">
            </div>
            
            <div class="row mb-3">
                <div class="col-md-3">
                    <label class="form-label">Jenis Dokumen <span class="text-danger">*</span></label>
                    <select name="type" id="docType" class="form-select" required>
                        <option value="MoU" <?php echo $row['type'] == 'MoU' ? 'selected' : ''; ?>>MoU (Memorandum of Understanding)</option>
                        <option value="PKS" <?php echo $row['type'] == 'PKS' ? 'selected' : ''; ?>>PKS (Perjanjian Kerja Sama)</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Status <span class="text-danger">*</span></label>
                    <select name="status" class="form-select" required>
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
                <div class="col-md-3">
                    <label class="form-label">Bidang</label>
                    <input type="text" name="field" class="form-control" value="<?php echo htmlspecialchars($row['field']); ?>" placeholder="Pendidikan, Kesehatan, IT, dll">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Referensi MoU (Khusus PKS)</label>
                    <select name="reference_id" class="form-select">
                        <option value="">-- Tanpa Referensi MoU --</option>
                        <?php foreach ($mouList as $mou): ?>
                            <option value="<?php echo $mou['id']; ?>" <?php echo $row['reference_id'] == $mou['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($mou['registration_number'] . ' - ' . $mou['title']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="row mb-3">
                <div class="col-md-3">
                    <label class="form-label">Tanggal Penandatanganan</label>
                    <input type="date" name="signing_date" class="form-control" value="<?php echo htmlspecialchars($row['signing_date'] ?? ''); ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Tempat Penandatanganan</label>
                    <input type="text" name="signing_location" class="form-control" value="<?php echo htmlspecialchars($row['signing_location'] ?? ''); ?>" placeholder="Ruang Rapat Setda">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Tanggal Mulai Berlaku <span class="text-danger">*</span></label>
                    <input type="date" name="start_date" class="form-control" value="<?php echo htmlspecialchars($row['start_date'] ?? ''); ?>" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Tanggal Berakhir <span class="text-danger">*</span></label>
                    <input type="date" name="end_date" class="form-control" value="<?php echo htmlspecialchars($row['end_date'] ?? ''); ?>" required>
                </div>
            </div>

            <div class="row mb-3">
                <div class="col-md-6">
                    <label class="form-label">Maksud & Tujuan</label>
                    <textarea name="objectives" class="form-control" rows="3" placeholder="Tujuan kerja sama..."><?php echo htmlspecialchars($row['objectives'] ?? ''); ?></textarea>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Ruang Lingkup</label>
                    <textarea name="scope" class="form-control" rows="3" placeholder="Ruang lingkup kerja sama..."><?php echo htmlspecialchars($row['scope'] ?? ''); ?></textarea>
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label">Keterangan Tambahan / Nilai Strategis</label>
                <textarea name="description" class="form-control" rows="2"><?php echo htmlspecialchars($row['description'] ?? ''); ?></textarea>
            </div>
        </div>
    </div>

    <!-- 2. DATA PIHAK KERJA SAMA -->
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-header bg-secondary text-white">
            <h5 class="mb-0"><i class="bi bi-people me-2"></i> 2. Data Pihak Terlibat</h5>
        </div>
        <div class="card-body">
            <div class="row">
                <!-- PIHAK PERTAMA -->
                <div class="col-md-6 border-end">
                    <h6 class="text-primary font-weight-bold mb-3 border-bottom pb-2">Pihak Pertama (Pemerintah)</h6>
                    <div class="mb-2">
                        <label class="form-label small">Nama Instansi</label>
                        <input type="text" name="party1_instance" class="form-control form-control-sm" value="<?php echo htmlspecialchars($party1['instance_name']); ?>" required>
                    </div>
                    <div class="row mb-2">
                        <div class="col-md-6">
                            <label class="form-label small">Nama Pejabat</label>
                            <input type="text" name="party1_official" class="form-control form-control-sm" value="<?php echo htmlspecialchars($party1['official_name']); ?>" placeholder="Nama Lengkap & Gelar">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small">Jabatan</label>
                            <input type="text" name="party1_position" class="form-control form-control-sm" value="<?php echo htmlspecialchars($party1['position']); ?>">
                        </div>
                    </div>
                    <div class="row mb-2">
                        <div class="col-md-6">
                            <label class="form-label small">Telepon / HP</label>
                            <input type="text" name="party1_phone" class="form-control form-control-sm" value="<?php echo htmlspecialchars($party1['phone']); ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small">Email</label>
                            <input type="email" name="party1_email" class="form-control form-control-sm" value="<?php echo htmlspecialchars($party1['email']); ?>">
                        </div>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small">Alamat Instansi</label>
                        <textarea name="party1_address" class="form-control form-control-sm" rows="2"><?php echo htmlspecialchars($party1['address']); ?></textarea>
                    </div>
                </div>

                <!-- PIHAK KEDUA -->
                <div class="col-md-6">
                    <h6 class="text-success font-weight-bold mb-3 border-bottom pb-2">Pihak Kedua (Mitra)</h6>
                    <div class="mb-2">
                        <label class="form-label small">Nama Instansi Mitra <span class="text-danger">*</span></label>
                        <input type="text" name="party2_instance" class="form-control form-control-sm" value="<?php echo htmlspecialchars($party2['instance_name']); ?>" required placeholder="Contoh: PT ABC / Universitas XYZ">
                    </div>
                    <div class="row mb-2">
                        <div class="col-md-6">
                            <label class="form-label small">Nama Pejabat Mitra</label>
                            <input type="text" name="party2_official" class="form-control form-control-sm" value="<?php echo htmlspecialchars($party2['official_name']); ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small">Jabatan Pejabat Mitra</label>
                            <input type="text" name="party2_position" class="form-control form-control-sm" value="<?php echo htmlspecialchars($party2['position']); ?>">
                        </div>
                    </div>
                    <div class="row mb-2">
                        <div class="col-md-6">
                            <label class="form-label small">Telepon / Kontak Mitra</label>
                            <input type="text" name="party2_phone" class="form-control form-control-sm" value="<?php echo htmlspecialchars($party2['phone']); ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small">Email Mitra</label>
                            <input type="email" name="party2_email" class="form-control form-control-sm" value="<?php echo htmlspecialchars($party2['email']); ?>">
                        </div>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small">Alamat Mitra</label>
                        <textarea name="party2_address" class="form-control form-control-sm" rows="2"><?php echo htmlspecialchars($party2['address']); ?></textarea>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- 3. UPLOAD DOKUMEN -->
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-header bg-dark text-white">
            <h5 class="mb-0"><i class="bi bi-file-earmark-arrow-up me-2"></i> 3. Repositori Dokumen</h5>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-5">
                    <label class="form-label">Kategori / Jenis Dokumen</label>
                    <select name="document_type" class="form-select">
                        <option value="Draft Dokumen">Draft Dokumen</option>
                        <option value="Dokumen Final (Bertandatangan)">Dokumen Final (Bertandatangan)</option>
                        <option value="Surat Permohonan">Surat Permohonan</option>
                        <option value="Telaahan Staf">Telaahan Staf</option>
                        <option value="Berita Acara">Berita Acara</option>
                        <option value="Lampiran Pendukung">Lampiran Pendukung</option>
                    </select>
                </div>
                <div class="col-md-7">
                    <label class="form-label">Pilih Berkas (PDF, DOCX, XLSX, JPG - Max 10MB)</label>
                    <input type="file" name="document_file" class="form-control" accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png">
                    <div class="form-text">Dapat diunggah kemudian atau ditambahkan lagi di halaman Detail Kerja Sama.</div>
                </div>
            </div>
        </div>
    </div>

    <div class="d-flex justify-content-end gap-2 mb-5">
        <a href="index.php" class="btn btn-secondary px-4">Batal</a>
        <button type="submit" class="btn btn-success px-4" style="background-color: #001f3f; border-color: #001f3f;">
            <i class="bi bi-save me-1"></i> Simpan Data Kerja Sama
        </button>
    </div>
</form>

<?php include '../../includes/footer.php'; ?>
