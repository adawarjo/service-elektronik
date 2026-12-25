<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../auth.php';

if (!is_admin()) {
    set_flash('danger', 'Hanya admin yang dapat mengakses backup & restore database.');
    redirect('/index.php');
}

$folderError = null;
if (!is_dir(BACKUP_DIR)) {
    if (!@mkdir(BACKUP_DIR, 0755, true) && !is_dir(BACKUP_DIR)) {
        $folderError = 'Folder "backups/" tidak ditemukan dan gagal dibuat otomatis. '
            . 'Kemungkinan permission folder induk tidak mengizinkan PHP membuat folder baru di hosting ini. '
            . 'Silakan buat folder "backups" secara manual lewat File Manager hosting Anda '
            . '(di dalam folder aplikasi ini, sejajar dengan folder "backup/"), lalu atur permission ke 755.';
    }
}
if (!$folderError && !is_writable(BACKUP_DIR)) {
    $folderError = 'Folder "backups/" ada, tapi tidak bisa ditulis oleh PHP (permission kurang). '
        . 'Ubah permission folder tsb ke 755 (atau 775) lewat File Manager hosting Anda.';
}

// daftar file backup yang ada, terbaru di atas
$backupList = [];
$totalUkuran = 0;
if (!$folderError) {
    $files = @glob(BACKUP_DIR . 'backup_*.sql') ?: [];
    usort($files, fn($a, $b) => filemtime($b) - filemtime($a));
    foreach ($files as $f) {
        $size = @filesize($f) ?: 0;
        $totalUkuran += $size;
        $backupList[] = [
            'nama' => basename($f),
            'ukuran' => $size,
            'tanggal' => @filemtime($f) ?: time(),
        ];
    }
}

function format_ukuran($bytes) {
    if ($bytes >= 1048576) return round($bytes / 1048576, 2) . ' MB';
    if ($bytes >= 1024) return round($bytes / 1024, 1) . ' KB';
    return $bytes . ' B';
}

$page_title = 'Backup & Restore Database'; $active = 'backup';
require_once __DIR__ . '/../includes/header.php';
?>

<?php if ($folderError): ?>
<div class="alert alert-danger">
    <i class="fa-solid fa-triangle-exclamation"></i> <b>Folder backup bermasalah:</b> <?= htmlspecialchars($folderError) ?>
</div>
<?php endif; ?>

<div class="row g-3">
    <div class="col-lg-6">
        <div class="card p-4">
            <h6 class="mb-3"><i class="fa-solid fa-database"></i> Buat Backup Baru</h6>
            <p class="text-muted small">
                Backup akan menyimpan seluruh struktur & data database (pelanggan, sparepart, transaksi, dll)
                ke dalam 1 file <code>.sql</code>. Nama file otomatis memakai tanggal &amp; jam saat backup dibuat.
            </p>
            <form method="POST" action="<?= BASE_URL ?>/backup/create.php">
                <button type="submit" class="btn btn-primary w-100 py-2" <?= $folderError ? 'disabled' : '' ?>>
                    <i class="fa-solid fa-download"></i> Buat & Simpan Backup Sekarang
                </button>
            </form>
        </div>

        <div class="card p-4 mt-3">
            <h6 class="mb-3 text-danger"><i class="fa-solid fa-triangle-exclamation"></i> Restore Database</h6>
            <div class="alert alert-danger small">
                <b>PERINGATAN:</b> Restore akan <b>MENGHAPUS SELURUH DATA SAAT INI</b> dan menggantinya
                dengan isi file backup yang diunggah. Tindakan ini <b>tidak bisa dibatalkan</b>.
                Sangat disarankan buat backup terbaru dulu sebelum melakukan restore.
            </div>
            <form method="POST" action="<?= BASE_URL ?>/backup/restore.php" enctype="multipart/form-data" id="formRestore">
                <div class="mb-3">
                    <label class="form-label">Pilih File Backup (.sql)</label>
                    <input type="file" name="sql_file" accept=".sql" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Ketik <code>TIMPA DATABASE</code> untuk konfirmasi</label>
                    <input type="text" id="konfirmasiRestore" class="form-control" placeholder="TIMPA DATABASE" autocomplete="off">
                </div>
                <button type="submit" class="btn btn-danger w-100 py-2" id="btnRestore" disabled>
                    <i class="fa-solid fa-triangle-exclamation"></i> Restore & Timpa Database
                </button>
            </form>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card p-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="mb-0"><i class="fa-solid fa-clock-rotate-left"></i> Riwayat Backup</h6>
                <span class="badge bg-secondary"><?= count($backupList) ?> file &bull; <?= format_ukuran($totalUkuran) ?></span>
            </div>
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0">
                    <thead><tr><th>Nama File</th><th>Ukuran</th><th class="no-print">Aksi</th></tr></thead>
                    <tbody>
                    <?php foreach ($backupList as $b): ?>
                        <tr>
                            <td>
                                <span class="d-block small fw-semibold"><?= htmlspecialchars($b['nama']) ?></span>
                                <span class="text-muted small"><?= tgl_indo(date('Y-m-d', $b['tanggal']), false) ?>, <?= date('H:i', $b['tanggal']) ?></span>
                            </td>
                            <td class="small"><?= format_ukuran($b['ukuran']) ?></td>
                            <td class="no-print">
                                <div class="d-flex gap-1">
                                    <a href="<?= BASE_URL ?>/backup/download.php?file=<?= urlencode($b['nama']) ?>" class="btn btn-sm btn-outline-primary" title="Unduh"><i class="fa-solid fa-download"></i></a>
                                    <a href="<?= BASE_URL ?>/backup/delete.php?file=<?= urlencode($b['nama']) ?>" class="btn btn-sm btn-outline-danger btn-delete" data-msg="Hapus file backup ini dari server? File yang sudah diunduh sebelumnya tidak akan terpengaruh." title="Hapus"><i class="fa-solid fa-trash"></i></a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (empty($backupList)): ?>
                        <tr><td colspan="3" class="text-center text-muted py-3">Belum ada backup. Klik "Buat & Simpan Backup Sekarang".</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <p class="text-muted small mt-3 mb-0">
                <i class="fa-solid fa-circle-info"></i> Sebaiknya unduh dan simpan file backup di luar server
                (Google Drive, komputer lokal, dll) secara berkala sebagai lapisan pengaman tambahan.
            </p>
        </div>
    </div>
</div>

<script>
document.getElementById('konfirmasiRestore').addEventListener('input', function () {
    document.getElementById('btnRestore').disabled = this.value.trim().toUpperCase() !== 'TIMPA DATABASE';
});

document.getElementById('formRestore').addEventListener('submit', function (e) {
    e.preventDefault();
    const form = this;
    Swal.fire({
        title: 'Yakin ingin restore?',
        html: 'Seluruh data saat ini akan <b>diganti total</b> dengan isi file backup.<br>Tindakan ini tidak bisa dibatalkan.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc2626',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Ya, Timpa Database',
        cancelButtonText: 'Batal'
    }).then(function (result) {
        if (result.isConfirmed) form.submit();
    });
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
