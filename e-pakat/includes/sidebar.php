<nav id="sidebarMenu" class="col-md-3 col-lg-2 d-md-block sidebar collapse">
    <div class="position-sticky pt-3">
        <h4 class="text-white text-center py-2 border-bottom">
            <i class="bi bi-shield-check me-1"></i> e-PAKAT
        </h4>
        <div class="text-center text-white-50 small mb-3">
            <?php echo isset($_SESSION['name']) ? htmlspecialchars($_SESSION['name']) : ''; ?><br>
            <span class="badge bg-secondary"><?php echo isset($_SESSION['role']) ? strtoupper($_SESSION['role']) : ''; ?></span>
        </div>
        <ul class="nav flex-column mt-3">
            <li class="nav-item">
                <a class="nav-link" href="<?php echo $base_url; ?>/modules/dashboard/index.php">
                    <i class="bi bi-speedometer2 me-2"></i> Dashboard
                </a>
            </li>
            
            <li class="nav-item">
                <a class="nav-link" href="<?php echo $base_url; ?>/modules/kerjasama/index.php">
                    <i class="bi bi-file-earmark-text me-2"></i> Semua Kerja Sama
                </a>
            </li>

            <li class="nav-item">
                <a class="nav-link" href="<?php echo $base_url; ?>/modules/kerjasama/index.php?type=MoU">
                    <i class="bi bi-journal-bookmark me-2"></i> Data MoU
                </a>
            </li>

            <li class="nav-item">
                <a class="nav-link" href="<?php echo $base_url; ?>/modules/kerjasama/index.php?type=PKS">
                    <i class="bi bi-journal-text me-2"></i> Data PKS
                </a>
            </li>

            <li class="nav-item">
                <a class="nav-link" href="<?php echo $base_url; ?>/modules/dokumen/index.php">
                    <i class="bi bi-folder2-open me-2"></i> Dokumen
                </a>
            </li>

            <li class="nav-item">
                <a class="nav-link" href="<?php echo $base_url; ?>/modules/laporan/index.php">
                    <i class="bi bi-printer me-2"></i> Laporan & Rekap
                </a>
            </li>

            <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
            <li class="nav-item">
                <a class="nav-link" href="<?php echo $base_url; ?>/modules/master/index.php">
                    <i class="bi bi-database me-2"></i> Master Data
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="<?php echo $base_url; ?>/modules/log/index.php">
                    <i class="bi bi-card-checklist me-2"></i> Log Aktivitas
                </a>
            </li>
            <?php endif; ?>

            <li class="nav-item mt-4">
                <a class="nav-link text-danger" href="<?php echo $base_url; ?>/auth/logout.php">
                    <i class="bi bi-box-arrow-right me-2"></i> Logout
                </a>
            </li>
        </ul>
    </div>
</nav>
