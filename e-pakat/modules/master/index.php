<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../../auth/login.php");
    exit();
}
require_once '../../config/db.php';

$base_url = '../..';
include '../../includes/header.php';

// Quick stats on master data
$count_users = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$count_parties = $pdo->query("SELECT COUNT(*) FROM parties")->fetchColumn();
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2"><i class="bi bi-database me-2 text-primary"></i> Master Data & Pengaturan Sistem</h1>
</div>

<div class="row g-4">
    <!-- 1. USER MANAGEMENT -->
    <div class="col-md-6 col-lg-4">
        <div class="card h-100 shadow-sm border-0">
            <div class="card-body text-center py-4">
                <i class="bi bi-people-fill display-4 text-primary mb-3"></i>
                <h5 class="fw-bold">Manajemen Pengguna</h5>
                <p class="text-muted small">Kelola akun Admin dan Viewer aplikasi e-PAKAT. Reset password dan status akun.</p>
                <div class="badge bg-light text-dark mb-3">Total: <?php echo $count_users; ?> Pengguna</div>
                <a href="pengguna/index.php" class="btn btn-outline-primary w-100">
                    <i class="bi bi-gear me-1"></i> Buka Manajemen Pengguna
                </a>
            </div>
        </div>
    </div>

    <!-- 2. MASTER PIHAK & MITRA -->
    <div class="col-md-6 col-lg-4">
        <div class="card h-100 shadow-sm border-0">
            <div class="card-body text-center py-4">
                <i class="bi bi-building display-4 text-success mb-3"></i>
                <h5 class="fw-bold">Database Instansi & Mitra</h5>
                <p class="text-muted small">Daftar instansi pemerintah dan mitra kerja sama yang tercatat di sistem.</p>
                <div class="badge bg-light text-dark mb-3">Total: <?php echo $count_parties; ?> Instansi/Mitra</div>
                <a href="../kerjasama/index.php" class="btn btn-outline-success w-100">
                    <i class="bi bi-eye me-1"></i> Lihat Data Terkait
                </a>
            </div>
        </div>
    </div>

    <!-- 3. LOG AKTIVITAS / AUDIT TRAIL -->
    <div class="col-md-6 col-lg-4">
        <div class="card h-100 shadow-sm border-0">
            <div class="card-body text-center py-4">
                <i class="bi bi-card-checklist display-4 text-dark mb-3"></i>
                <h5 class="fw-bold">Audit Trail & Log</h5>
                <p class="text-muted small">Riwayat lengkap aktivitas login, tambah, ubah, hapus, dan unggah berkas.</p>
                <div class="badge bg-light text-dark mb-3">Keamanan Terpantau</div>
                <a href="../log/index.php" class="btn btn-outline-dark w-100">
                    <i class="bi bi-shield-lock me-1"></i> Buka Log Aktivitas
                </a>
            </div>
        </div>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>
