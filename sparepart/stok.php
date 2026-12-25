<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../auth.php';

$id = $_GET['id'] ?? null;
if (!$id) redirect('/sparepart/index.php');

$stmt = $pdo->prepare("SELECT * FROM spareparts WHERE id=?");
$stmt->execute([$id]);
$sp = $stmt->fetch();
if (!$sp) { set_flash('danger', 'Sparepart tidak ditemukan.'); redirect('/sparepart/index.php'); }

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $jenis = $_POST['jenis'];
    $qty = (int)$_POST['qty'];
    $keterangan = trim($_POST['keterangan']);

    if ($qty <= 0) {
        $error = 'Jumlah harus lebih dari 0.';
    } elseif ($jenis === 'keluar' && $qty > $sp['stok']) {
        $error = 'Stok tidak mencukupi. Stok saat ini: ' . $sp['stok'];
    } else {
        $pdo->beginTransaction();
        try {
            $stokBaru = $jenis === 'masuk' ? $sp['stok'] + $qty : $sp['stok'] - $qty;
            $pdo->prepare("UPDATE spareparts SET stok=? WHERE id=?")->execute([$stokBaru, $id]);
            $pdo->prepare("INSERT INTO stock_movements (sparepart_id, jenis, qty, keterangan, user_id) VALUES (?,?,?,?,?)")
                ->execute([$id, $jenis, $qty, $keterangan ?: '-', $_SESSION['user_id']]);
            $pdo->commit();
            set_flash('success', 'Stok berhasil diperbarui.');
            redirect('/sparepart/stok.php?id=' . $id);
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = 'Gagal memperbarui stok: ' . $e->getMessage();
        }
    }
}

$riwayat = $pdo->prepare("SELECT sm.*, u.nama_lengkap FROM stock_movements sm LEFT JOIN users u ON u.id=sm.user_id WHERE sparepart_id=? ORDER BY sm.id DESC LIMIT 30");
$riwayat->execute([$id]);
$riwayat = $riwayat->fetchAll();

$page_title = 'Atur Stok - ' . $sp['nama']; $active = 'sparepart';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="row g-3">
    <div class="col-lg-5">
        <div class="card p-4">
            <h6><?= htmlspecialchars($sp['nama']) ?> <span class="text-muted">(<?= htmlspecialchars($sp['kode']) ?>)</span></h6>
            <p class="mb-3">Stok saat ini: <b class="fs-5 text-primary"><?= $sp['stok'] ?> <?= htmlspecialchars($sp['satuan']) ?></b></p>
            <?php if ($error): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>
            <form method="POST">
                <div class="mb-3">
                    <label class="form-label">Jenis Transaksi</label>
                    <select name="jenis" class="form-select" required>
                        <option value="masuk">Stok Masuk (Pembelian)</option>
                        <option value="keluar">Stok Keluar (Manual)</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label">Jumlah</label>
                    <input type="number" name="qty" class="form-control" min="1" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Keterangan</label>
                    <input type="text" name="keterangan" class="form-control" placeholder="Contoh: Pembelian dari supplier A">
                </div>
                <button type="submit" class="btn btn-primary w-100"><i class="fa-solid fa-save"></i> Simpan</button>
            </form>
            <a href="<?= BASE_URL ?>/sparepart/index.php" class="btn btn-outline-secondary w-100 mt-2">Kembali</a>
        </div>
    </div>
    <div class="col-lg-7">
        <div class="card p-3">
            <h6 class="mb-3">Riwayat Mutasi Stok</h6>
            <div class="table-responsive">
                <table class="table table-sm table-hover mb-0">
                    <thead><tr><th>Tanggal</th><th>Jenis</th><th>Qty</th><th>Keterangan</th><th>User</th></tr></thead>
                    <tbody>
                    <?php foreach ($riwayat as $r): ?>
                        <tr>
                            <td><?= tgl_indo($r['tanggal'], true) ?></td>
                            <td>
                                <?php if ($r['jenis'] === 'masuk'): ?>
                                    <span class="badge bg-success badge-status">Masuk</span>
                                <?php elseif ($r['jenis'] === 'keluar'): ?>
                                    <span class="badge bg-danger badge-status">Keluar</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary badge-status">Sesuaikan</span>
                                <?php endif; ?>
                            </td>
                            <td><?= $r['qty'] ?></td>
                            <td><?= htmlspecialchars($r['keterangan']) ?> <?= $r['referensi'] ? '('.htmlspecialchars($r['referensi']).')' : '' ?></td>
                            <td><?= htmlspecialchars($r['nama_lengkap'] ?? '-') ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (empty($riwayat)): ?>
                        <tr><td colspan="5" class="text-center text-muted py-3">Belum ada riwayat mutasi</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
