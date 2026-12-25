<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../auth.php';

$id = $_GET['id'] ?? null;
$data = ['kode'=>'','nama'=>'','kategori_id'=>'','satuan'=>'pcs','stok'=>0,'stok_minimum'=>3,'harga_beli'=>0,'harga_jual'=>0];
$isEdit = false;

if ($id) {
    $stmt = $pdo->prepare("SELECT * FROM spareparts WHERE id=?");
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if ($row) { $data = $row; $isEdit = true; }
}

$kategoriList = $pdo->query("SELECT id, nama FROM kategori_sparepart ORDER BY nama")->fetchAll();

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $kode = trim($_POST['kode']);
    $nama = trim($_POST['nama']);
    $kategori_id = $_POST['kategori_id'] !== '' ? (int)$_POST['kategori_id'] : null;
    $satuan = trim($_POST['satuan']) ?: 'pcs';
    $stok = (int)$_POST['stok'];
    $stok_minimum = (int)$_POST['stok_minimum'];
    $harga_beli = (float) (preg_replace('/[^0-9]/', '', $_POST['harga_beli']) ?: 0);
    $harga_jual = (float) (preg_replace('/[^0-9]/', '', $_POST['harga_jual']) ?: 0);

    if ($kode === '' || $nama === '') {
        $error = 'Kode dan nama sparepart wajib diisi.';
    } else {
        try {
            if ($isEdit) {
                $stmt = $pdo->prepare("UPDATE spareparts SET kode=?, nama=?, kategori_id=?, satuan=?, stok_minimum=?, harga_beli=?, harga_jual=? WHERE id=?");
                $stmt->execute([$kode, $nama, $kategori_id, $satuan, $stok_minimum, $harga_beli, $harga_jual, $id]);
                set_flash('success', 'Sparepart berhasil diperbarui.');
            } else {
                $stmt = $pdo->prepare("INSERT INTO spareparts (kode, nama, kategori_id, satuan, stok, stok_minimum, harga_beli, harga_jual) VALUES (?,?,?,?,?,?,?,?)");
                $stmt->execute([$kode, $nama, $kategori_id, $satuan, $stok, $stok_minimum, $harga_beli, $harga_jual]);
                $newId = $pdo->lastInsertId();
                if ($stok > 0) {
                    $pdo->prepare("INSERT INTO stock_movements (sparepart_id, jenis, qty, keterangan, user_id) VALUES (?,?,?,?,?)")
                        ->execute([$newId, 'masuk', $stok, 'Stok awal', $_SESSION['user_id']]);
                }
                set_flash('success', 'Sparepart baru berhasil ditambahkan.');
            }
            redirect('/sparepart/index.php');
        } catch (PDOException $e) {
            $error = str_contains($e->getMessage(), 'Duplicate') ? 'Kode sparepart sudah digunakan.' : 'Terjadi kesalahan: ' . $e->getMessage();
        }
    }
}

$page_title = $isEdit ? 'Edit Sparepart' : 'Tambah Sparepart'; $active = 'sparepart';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="card p-4" style="max-width:700px;">
    <?php if ($error): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <form method="POST">
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label">Kode Sparepart *</label>
                <input type="text" name="kode" class="form-control" value="<?= htmlspecialchars($data['kode']) ?>" required>
            </div>
            <div class="col-md-6">
                <label class="form-label">Kategori</label>
                <div class="input-group">
                    <select name="kategori_id" class="form-select">
                        <option value="">-- Tanpa Kategori --</option>
                        <?php foreach ($kategoriList as $k): ?>
                            <option value="<?= $k['id'] ?>" <?= (string)$data['kategori_id'] === (string)$k['id'] ? 'selected' : '' ?>><?= htmlspecialchars($k['nama']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <a href="<?= BASE_URL ?>/kategori/index.php" target="_blank" class="btn btn-outline-secondary" title="Kelola kategori"><i class="fa-solid fa-tags"></i></a>
                </div>
            </div>
            <div class="col-12">
                <label class="form-label">Nama Sparepart *</label>
                <input type="text" name="nama" class="form-control" value="<?= htmlspecialchars($data['nama']) ?>" required>
            </div>
            <div class="col-md-4">
                <label class="form-label">Satuan</label>
                <input type="text" name="satuan" class="form-control" value="<?= htmlspecialchars($data['satuan']) ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label">Stok <?= $isEdit ? 'Saat Ini' : 'Awal' ?></label>
                <input type="number" name="stok" class="form-control" value="<?= (int)$data['stok'] ?>" min="0" <?= $isEdit ? 'readonly' : '' ?>>
                <?php if ($isEdit): ?><small class="text-muted">Ubah stok lewat menu "Atur Stok"</small><?php endif; ?>
            </div>
            <div class="col-md-4">
                <label class="form-label">Stok Minimum (Alert)</label>
                <input type="number" name="stok_minimum" class="form-control" value="<?= (int)$data['stok_minimum'] ?>" min="0">
            </div>
            <div class="col-md-6">
                <label class="form-label">Harga Beli (Rp)</label>
                <input type="text" inputmode="numeric" name="harga_beli" class="form-control money-input" value="<?= (int)$data['harga_beli'] ?>" required>
            </div>
            <div class="col-md-6">
                <label class="form-label">Harga Jual (Rp)</label>
                <input type="text" inputmode="numeric" name="harga_jual" class="form-control money-input" value="<?= (int)$data['harga_jual'] ?>" required>
            </div>
        </div>
        <div class="d-flex gap-2 mt-4">
            <button type="submit" class="btn btn-primary px-4"><i class="fa-solid fa-save"></i> Simpan</button>
            <a href="<?= BASE_URL ?>/sparepart/index.php" class="btn btn-outline-secondary px-4">Batal</a>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
