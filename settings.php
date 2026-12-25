<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth.php';

if (!is_admin()) {
    set_flash('danger', 'Hanya admin yang dapat mengubah pengaturan.');
    redirect('/index.php');
}

// pastikan baris pengaturan ada
$pdo->exec("INSERT IGNORE INTO settings (id) VALUES (1)");

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama_usaha = trim($_POST['nama_usaha']);
    $alamat = trim($_POST['alamat']);
    $telepon = trim($_POST['telepon']);
    $whatsapp = trim($_POST['whatsapp']);
    $email = trim($_POST['email']);
    $jam_operasional = trim($_POST['jam_operasional']);
    $catatan_invoice = trim($_POST['catatan_invoice']);

    if ($nama_usaha === '') {
        $error = 'Nama tempat service wajib diisi.';
    } else {
        $logoPath = null;
        // upload logo jika ada file baru
        if (isset($_FILES['logo']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($_FILES['logo']['name'], PATHINFO_EXTENSION));
            $allowed = ['jpg', 'jpeg', 'png', 'webp'];
            if (!in_array($ext, $allowed)) {
                $error = 'Format logo harus JPG, PNG, atau WEBP.';
            } elseif ($_FILES['logo']['size'] > 2 * 1024 * 1024) {
                $error = 'Ukuran logo maksimal 2MB.';
            } else {
                $uploadDir = __DIR__ . '/uploads/';
                $filename = 'logo_' . time() . '.' . $ext;
                if (move_uploaded_file($_FILES['logo']['tmp_name'], $uploadDir . $filename)) {
                    $logoPath = $filename;
                } else {
                    $error = 'Gagal mengunggah logo.';
                }
            }
        }

        if (!$error) {
            if ($logoPath) {
                // hapus logo lama jika ada
                $old = $pdo->query("SELECT logo FROM settings WHERE id=1")->fetch();
                if ($old && $old['logo'] && file_exists(__DIR__ . '/uploads/' . $old['logo'])) {
                    @unlink(__DIR__ . '/uploads/' . $old['logo']);
                }
                $stmt = $pdo->prepare("UPDATE settings SET nama_usaha=?, alamat=?, telepon=?, whatsapp=?, email=?, jam_operasional=?, catatan_invoice=?, logo=? WHERE id=1");
                $stmt->execute([$nama_usaha, $alamat, $telepon, $whatsapp, $email, $jam_operasional, $catatan_invoice, $logoPath]);
            } else {
                $stmt = $pdo->prepare("UPDATE settings SET nama_usaha=?, alamat=?, telepon=?, whatsapp=?, email=?, jam_operasional=?, catatan_invoice=? WHERE id=1");
                $stmt->execute([$nama_usaha, $alamat, $telepon, $whatsapp, $email, $jam_operasional, $catatan_invoice]);
            }
            set_flash('success', 'Pengaturan berhasil disimpan.');
            redirect('/settings.php');
        }
    }
}

$settings = $pdo->query("SELECT * FROM settings WHERE id=1")->fetch();

$page_title = 'Pengaturan'; $active = 'settings';
require_once __DIR__ . '/includes/header.php';
?>

<div class="row g-3">
    <div class="col-lg-8">
        <div class="card p-4">
            <h6 class="mb-3"><i class="fa-solid fa-store"></i> Informasi Tempat Service</h6>
            <?php if ($error): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>
            <form method="POST" enctype="multipart/form-data">
                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label">Nama Tempat Service *</label>
                        <input type="text" name="nama_usaha" class="form-control" value="<?= htmlspecialchars($settings['nama_usaha']) ?>" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Alamat</label>
                        <textarea name="alamat" class="form-control" rows="2"><?= htmlspecialchars($settings['alamat']) ?></textarea>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Telepon</label>
                        <input type="text" name="telepon" class="form-control" value="<?= htmlspecialchars($settings['telepon']) ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">WhatsApp</label>
                        <input type="text" name="whatsapp" class="form-control" value="<?= htmlspecialchars($settings['whatsapp']) ?>" placeholder="Contoh: 081234567890">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($settings['email']) ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Jam Operasional</label>
                        <input type="text" name="jam_operasional" class="form-control" value="<?= htmlspecialchars($settings['jam_operasional']) ?>" placeholder="Contoh: Senin - Sabtu, 08.00 - 17.00">
                    </div>
                    <div class="col-12">
                        <label class="form-label">Catatan Kaki Invoice</label>
                        <textarea name="catatan_invoice" class="form-control" rows="2"><?= htmlspecialchars($settings['catatan_invoice']) ?></textarea>
                        <small class="text-muted">Teks ini akan tampil di bagian bawah invoice cetak.</small>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Logo</label>
                        <input type="file" name="logo" class="form-control" accept=".jpg,.jpeg,.png,.webp">
                        <small class="text-muted">Format JPG/PNG/WEBP, maksimal 2MB. Kosongkan jika tidak ingin mengubah logo.</small>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary px-4 mt-4"><i class="fa-solid fa-save"></i> Simpan Pengaturan</button>
            </form>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card p-4 text-center">
            <h6 class="mb-3">Logo Saat Ini</h6>
            <?php if ($settings['logo']): ?>
                <img src="<?= BASE_URL ?>/uploads/<?= htmlspecialchars($settings['logo']) ?>" alt="Logo" class="img-fluid rounded mb-2" style="max-height:150px;">
            <?php else: ?>
                <div class="text-muted py-5"><i class="fa-solid fa-image fs-1"></i><p class="mb-0 mt-2">Belum ada logo</p></div>
            <?php endif; ?>
        </div>

        <div class="card p-4 mt-3">
            <h6 class="mb-2"><i class="fa-solid fa-eye"></i> Pratinjau</h6>
            <p class="mb-1 fw-bold"><?= htmlspecialchars($settings['nama_usaha']) ?></p>
            <p class="mb-1 small text-muted"><?= htmlspecialchars($settings['alamat'] ?: '-') ?></p>
            <p class="mb-1 small text-muted">Telp: <?= htmlspecialchars($settings['telepon'] ?: '-') ?></p>
            <p class="mb-0 small text-muted">Jam Buka: <?= htmlspecialchars($settings['jam_operasional'] ?: '-') ?></p>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
