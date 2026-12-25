<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../auth.php';

$search = trim($_GET['q'] ?? '');
$filter = $_GET['filter'] ?? '';
$kategoriFilter = $_GET['kategori_id'] ?? '';

$sql = "SELECT sp.*, k.nama as nama_kategori FROM spareparts sp LEFT JOIN kategori_sparepart k ON k.id = sp.kategori_id WHERE 1=1";
$params = [];
if ($search !== '') {
    $sql .= " AND (sp.nama LIKE ? OR sp.kode LIKE ? OR k.nama LIKE ?)";
    $params = ["%$search%", "%$search%", "%$search%"];
}
if ($filter === 'menipis') {
    $sql .= " AND sp.stok <= sp.stok_minimum";
}
if ($kategoriFilter !== '') {
    $sql .= " AND sp.kategori_id = ?";
    $params[] = $kategoriFilter;
}
$sql .= " ORDER BY sp.nama ASC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$spareparts = $stmt->fetchAll();

$kategoriList = $pdo->query("SELECT id, nama FROM kategori_sparepart ORDER BY nama")->fetchAll();

$totalNilaiStok = $pdo->query("SELECT COALESCE(SUM(stok*harga_beli),0) t FROM spareparts")->fetch()['t'];

$page_title = 'Stok Sparepart'; $active = 'sparepart';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="row g-3 mb-3">
    <div class="col-md-4">
        <div class="stat-card bg-purple">
            <i class="fa-solid fa-boxes-stacked"></i>
            <h3><?= count($spareparts) ?></h3>
            <small>Jenis Sparepart Ditampilkan</small>
        </div>
    </div>
    <div class="col-md-4">
        <div class="stat-card bg-green">
            <i class="fa-solid fa-warehouse"></i>
            <h3 style="font-size:1.3rem;"><?= rupiah($totalNilaiStok) ?></h3>
            <small>Total Nilai Stok (Harga Beli)</small>
        </div>
    </div>
    <div class="col-md-4">
        <div class="stat-card bg-red">
            <i class="fa-solid fa-triangle-exclamation"></i>
            <h3><?= $pdo->query("SELECT COUNT(*) c FROM spareparts WHERE stok <= stok_minimum")->fetch()['c'] ?></h3>
            <small>Stok Menipis</small>
        </div>
    </div>
</div>

<div class="card p-3">
    <div class="d-flex flex-wrap gap-2 justify-content-between align-items-center mb-3">
        <form class="d-flex gap-2 flex-grow-1 flex-wrap" style="max-width:560px" method="GET">
            <input type="text" name="q" class="form-control" style="max-width:260px" placeholder="Cari kode/nama/kategori..." value="<?= htmlspecialchars($search) ?>">
            <select name="kategori_id" class="form-select" style="max-width:180px" onchange="this.form.submit()">
                <option value="">Semua Kategori</option>
                <?php foreach ($kategoriList as $k): ?>
                    <option value="<?= $k['id'] ?>" <?= $kategoriFilter == $k['id'] ? 'selected' : '' ?>><?= htmlspecialchars($k['nama']) ?></option>
                <?php endforeach; ?>
            </select>
            <button class="btn btn-outline-secondary"><i class="fa-solid fa-search"></i></button>
        </form>
        <div class="d-flex gap-2">
            <a href="<?= BASE_URL ?>/sparepart/import.php" class="btn btn-outline-success">
                <i class="fa-solid fa-file-csv"></i> Import CSV
            </a>
            <a href="<?= BASE_URL ?>/sparepart/form.php" class="btn btn-primary">
                <i class="fa-solid fa-plus"></i> Tambah Sparepart
            </a>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr>
                <th>Kode</th><th>Nama</th><th>Kategori</th><th>Stok</th><th>Harga Beli</th><th>Harga Jual</th><th class="no-print">Aksi</th>
            </tr></thead>
            <tbody>
            <?php foreach ($spareparts as $sp): ?>
                <tr>
                    <td><?= htmlspecialchars($sp['kode']) ?></td>
                    <td><?= htmlspecialchars($sp['nama']) ?></td>
                    <td><?= htmlspecialchars($sp['nama_kategori'] ?: '-') ?></td>
                    <td>
                        <?= $sp['stok'] ?> <?= htmlspecialchars($sp['satuan']) ?>
                        <?php if ($sp['stok'] <= $sp['stok_minimum']): ?>
                            <span class="badge bg-danger badge-status">Menipis</span>
                        <?php endif; ?>
                    </td>
                    <td><?= rupiah($sp['harga_beli']) ?></td>
                    <td><?= rupiah($sp['harga_jual']) ?></td>
                    <td class="no-print">
                        <div class="d-flex gap-1">
                            <a href="<?= BASE_URL ?>/sparepart/stok.php?id=<?= $sp['id'] ?>" class="btn btn-sm btn-outline-success" title="Atur Stok"><i class="fa-solid fa-right-left"></i></a>
                            <a href="<?= BASE_URL ?>/sparepart/form.php?id=<?= $sp['id'] ?>" class="btn btn-sm btn-outline-primary" title="Edit"><i class="fa-solid fa-pen"></i></a>
                            <a href="<?= BASE_URL ?>/sparepart/delete.php?id=<?= $sp['id'] ?>" class="btn btn-sm btn-outline-danger btn-delete" data-msg="Hapus sparepart ini?" title="Hapus"><i class="fa-solid fa-trash"></i></a>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (empty($spareparts)): ?>
                <tr><td colspan="7" class="text-center text-muted py-3">Tidak ada data sparepart</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
