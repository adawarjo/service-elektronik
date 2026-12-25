<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../auth.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'delete') {
        $pdo->prepare("DELETE FROM expenses WHERE id=?")->execute([$_POST['id']]);
        set_flash('success', 'Pengeluaran dihapus.');
    } else {
        $tanggal = $_POST['tanggal'];
        $kategori = trim($_POST['kategori']);
        $deskripsi = trim($_POST['deskripsi']);
        $jumlah = (float) (preg_replace('/[^0-9]/', '', $_POST['jumlah']) ?: 0);
        if ($tanggal && $kategori && $jumlah > 0) {
            $pdo->prepare("INSERT INTO expenses (tanggal, kategori, deskripsi, jumlah) VALUES (?,?,?,?)")
                ->execute([$tanggal, $kategori, $deskripsi, $jumlah]);
            set_flash('success', 'Pengeluaran berhasil dicatat.');
        }
    }
    redirect('/report/expense.php');
}

$bulan = $_GET['bulan'] ?? date('Y-m');
$stmt = $pdo->prepare("SELECT * FROM expenses WHERE DATE_FORMAT(tanggal,'%Y-%m')=? ORDER BY tanggal DESC, id DESC");
$stmt->execute([$bulan]);
$expenses = $stmt->fetchAll();
$totalBulan = array_sum(array_column($expenses, 'jumlah'));

$kategoriList = ['Listrik','Sewa','Gaji Karyawan','Pembelian Sparepart','Transportasi','Peralatan','Internet','Lainnya'];

$page_title = 'Pengeluaran Operasional'; $active = 'expense';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="row g-3">
    <div class="col-lg-4">
        <div class="card p-4">
            <h6 class="mb-3"><i class="fa-solid fa-plus-circle"></i> Catat Pengeluaran</h6>
            <form method="POST">
                <div class="mb-3">
                    <label class="form-label">Tanggal</label>
                    <input type="date" name="tanggal" class="form-control" value="<?= date('Y-m-d') ?>" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Kategori</label>
                    <select name="kategori" class="form-select" required>
                        <?php foreach ($kategoriList as $k): ?><option value="<?= $k ?>"><?= $k ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label">Deskripsi</label>
                    <input type="text" name="deskripsi" class="form-control">
                </div>
                <div class="mb-3">
                    <label class="form-label">Jumlah (Rp)</label>
                    <input type="text" inputmode="numeric" name="jumlah" class="form-control money-input" required>
                </div>
                <button type="submit" class="btn btn-primary w-100"><i class="fa-solid fa-save"></i> Simpan</button>
            </form>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="card p-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
                <h6 class="mb-0">Daftar Pengeluaran</h6>
                <form method="GET" class="d-flex gap-2">
                    <input type="month" name="bulan" class="form-control" value="<?= htmlspecialchars($bulan) ?>" onchange="this.form.submit()">
                </form>
            </div>
            <div class="alert alert-danger d-flex justify-content-between">
                <span>Total Pengeluaran Bulan Ini</span><b><?= rupiah($totalBulan) ?></b>
            </div>
            <div class="table-responsive">
                <table class="table table-sm table-hover mb-0">
                    <thead><tr><th>Tanggal</th><th>Kategori</th><th>Deskripsi</th><th class="text-end">Jumlah</th><th class="no-print"></th></tr></thead>
                    <tbody>
                    <?php foreach ($expenses as $e): ?>
                        <tr>
                            <td><?= tgl_indo($e['tanggal']) ?></td>
                            <td><span class="badge bg-secondary"><?= htmlspecialchars($e['kategori']) ?></span></td>
                            <td><?= htmlspecialchars($e['deskripsi'] ?: '-') ?></td>
                            <td class="text-end"><?= rupiah($e['jumlah']) ?></td>
                            <td class="no-print">
                                <form method="POST" class="form-delete" data-msg="Hapus catatan pengeluaran ini?">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= $e['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-danger"><i class="fa-solid fa-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (empty($expenses)): ?>
                        <tr><td colspan="5" class="text-center text-muted py-3">Belum ada pengeluaran bulan ini</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
