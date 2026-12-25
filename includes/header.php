<?php
// $page_title & $active harus di-set di file pemanggil sebelum include ini
$page_title = $page_title ?? 'Dashboard';
$active = $active ?? '';
$user = current_user();
$settings = get_settings($pdo);
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars($page_title) ?> - <?= htmlspecialchars($settings['nama_usaha']) ?></title>

<!-- PWA -->
<link rel="manifest" href="<?= BASE_URL ?>/manifest.php">
<meta name="theme-color" content="#2563eb">
<link rel="icon" href="<?= BASE_URL ?>/assets/icons/favicon-32.png" sizes="32x32">
<link rel="apple-touch-icon" href="<?= BASE_URL ?>/assets/icons/apple-touch-icon.png">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
<meta name="apple-mobile-web-app-title" content="ServiceKu">

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
<link rel="stylesheet" href="<?= asset_url('/assets/css/custom.css') ?>">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
if ('serviceWorker' in navigator) {
    window.addEventListener('load', function () {
        navigator.serviceWorker.register('<?= BASE_URL ?>/sw.js').catch(function (err) {
            console.warn('Gagal mendaftarkan Service Worker:', err);
        });
    });
}
</script>
</head>
<body>

<!-- SIDEBAR -->
<nav id="sidebar" class="sidebar">
    <div class="sidebar-brand">
        <?php if ($settings['logo']): ?>
            <img src="<?= BASE_URL ?>/uploads/<?= htmlspecialchars($settings['logo']) ?>" alt="Logo" style="width:28px;height:28px;object-fit:cover;border-radius:6px;">
        <?php else: ?>
            <i class="fa-solid fa-screwdriver-wrench"></i>
        <?php endif; ?>
        <span class="text-truncate"><?= htmlspecialchars($settings['nama_usaha']) ?></span>
    </div>
    <ul class="sidebar-menu">
        <li class="<?= $active === 'dashboard' ? 'active' : '' ?>">
            <a href="<?= BASE_URL ?>/index.php"><i class="fa-solid fa-gauge"></i> <span>Dashboard</span></a>
        </li>
        <li class="<?= $active === 'service' ? 'active' : '' ?>">
            <a href="<?= BASE_URL ?>/service/index.php"><i class="fa-solid fa-toolbox"></i> <span>Transaksi Service</span></a>
        </li>
        <li class="<?= $active === 'riwayat' ? 'active' : '' ?>">
            <a href="<?= BASE_URL ?>/riwayat/index.php"><i class="fa-solid fa-clock-rotate-left"></i> <span>Riwayat Service</span></a>
        </li>
        <li class="<?= $active === 'sparepart' ? 'active' : '' ?>">
            <a href="<?= BASE_URL ?>/sparepart/index.php"><i class="fa-solid fa-boxes-stacked"></i> <span>Stok Sparepart</span></a>
        </li>
        <li class="<?= $active === 'kategori' ? 'active' : '' ?>">
            <a href="<?= BASE_URL ?>/kategori/index.php"><i class="fa-solid fa-tags"></i> <span>Kategori Sparepart</span></a>
        </li>
        <li class="<?= $active === 'customer' ? 'active' : '' ?>">
            <a href="<?= BASE_URL ?>/customer/index.php"><i class="fa-solid fa-users"></i> <span>Pelanggan</span></a>
        </li>
        <li class="<?= $active === 'expense' ? 'active' : '' ?>">
            <a href="<?= BASE_URL ?>/report/expense.php"><i class="fa-solid fa-money-bill-wave"></i> <span>Pengeluaran</span></a>
        </li>
        <li class="<?= $active === 'report' ? 'active' : '' ?>">
            <a href="<?= BASE_URL ?>/report/index.php"><i class="fa-solid fa-chart-line"></i> <span>Laporan Keuangan</span></a>
        </li>
        <?php if (is_admin()): ?>
        <li class="<?= $active === 'settings' ? 'active' : '' ?>">
            <a href="<?= BASE_URL ?>/settings.php"><i class="fa-solid fa-gear"></i> <span>Pengaturan</span></a>
        </li>
        <li class="<?= $active === 'backup' ? 'active' : '' ?>">
            <a href="<?= BASE_URL ?>/backup/index.php"><i class="fa-solid fa-database"></i> <span>Backup & Restore</span></a>
        </li>
        <?php endif; ?>
        <li id="menuInstallPWA" class="d-none">
            <a href="#" id="btnInstallPWA"><i class="fa-solid fa-mobile-screen-button"></i> <span>Install Aplikasi</span></a>
        </li>
    </ul>
</nav>
<div class="sidebar-overlay" id="sidebarOverlay"></div>

<!-- MAIN -->
<div class="main-content" id="mainContent">
    <!-- TOPBAR -->
    <div class="topbar">
        <button class="btn-toggle" id="btnToggleSidebar"><i class="fa-solid fa-bars"></i></button>
        <h5 class="mb-0 flex-grow-1"><?= htmlspecialchars($page_title) ?></h5>
        <div class="dropdown">
            <button class="btn btn-light d-flex align-items-center gap-2" data-bs-toggle="dropdown">
                <i class="fa-solid fa-circle-user fs-5"></i>
                <span class="d-none d-sm-inline"><?= htmlspecialchars($user['nama']) ?></span>
            </button>
            <ul class="dropdown-menu dropdown-menu-end">
                <li><span class="dropdown-item-text text-muted small">Role: <?= htmlspecialchars($user['role']) ?></span></li>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item" href="<?= BASE_URL ?>/account/password.php"><i class="fa-solid fa-key"></i> Ganti Password</a></li>
                <li><a class="dropdown-item text-danger" href="<?= BASE_URL ?>/auth/logout.php"><i class="fa-solid fa-right-from-bracket"></i> Keluar</a></li>
            </ul>
        </div>
    </div>

    <div class="page-content">
        <?php $flash = get_flash(); ?>
        <?php if ($flash):
            $swalIcon = ['success' => 'success', 'danger' => 'error', 'warning' => 'warning', 'info' => 'info'][$flash['type']] ?? 'info';
        ?>
        <script>
        document.addEventListener('DOMContentLoaded', function () {
            Swal.fire({
                icon: '<?= $swalIcon ?>',
                title: <?= json_encode($flash['msg']) ?>,
                toast: true,
                position: 'top-end',
                showConfirmButton: false,
                timer: 3500,
                timerProgressBar: true
            });
        });
        </script>
        <?php endif; ?>
