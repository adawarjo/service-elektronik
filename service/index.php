<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../auth.php';

$search = trim($_GET['q'] ?? '');
$status = $_GET['status'] ?? '';
$dari = $_GET['dari'] ?? '';
$sampai = $_GET['sampai'] ?? '';

$sql = "
    SELECT s.*, c.nama as nama_customer, c.telepon,
        GROUP_CONCAT(DISTINCT sd.jenis_perangkat ORDER BY sd.urutan SEPARATOR ', ') as daftar_perangkat,
        COUNT(DISTINCT sd.id) as jumlah_perangkat,
        GROUP_CONCAT(DISTINCT sd.status) as daftar_status
    FROM services s
    JOIN customers c ON c.id = s.customer_id
    LEFT JOIN service_devices sd ON sd.service_id = s.id
    WHERE 1=1
";
$params = [];
if ($search !== '') {
    $sql .= " AND (s.invoice_no LIKE ? OR c.nama LIKE ? OR sd.jenis_perangkat LIKE ? OR sd.merk LIKE ? OR sd.nomor_seri LIKE ?)";
    $params = array_merge($params, ["%$search%", "%$search%", "%$search%", "%$search%", "%$search%"]);
}
if ($status !== '') {
    $sql .= " AND EXISTS (SELECT 1 FROM service_devices sd2 WHERE sd2.service_id = s.id AND sd2.status = ?)";
    $params[] = $status;
}
if ($dari !== '') { $sql .= " AND s.tanggal_masuk >= ?"; $params[] = $dari; }
if ($sampai !== '') { $sql .= " AND s.tanggal_masuk <= ?"; $params[] = $sampai; }
$sql .= " GROUP BY s.id ORDER BY s.id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$services = $stmt->fetchAll();

$statusColor = status_perangkat_color();
$statusLabel = status_perangkat_label();
$bayarColor = ['belum_lunas'=>'danger','dp'=>'warning','lunas'=>'success'];
$bayarLabel = ['belum_lunas'=>'Belum Lunas','dp'=>'DP','lunas'=>'Lunas'];

$page_title = 'Transaksi Service'; $active = 'service';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="card p-3 mb-3">
    <form class="row g-2" method="GET">
        <div class="col-md-4">
            <input type="text" name="q" class="form-control" placeholder="Cari invoice/pelanggan/perangkat/no.seri..." value="<?= htmlspecialchars($search) ?>">
        </div>
        <div class="col-6 col-md-2">
            <select name="status" class="form-select">
                <option value="">Semua Status</option>
                <?php foreach ($statusLabel as $k=>$v): ?>
                    <option value="<?= $k ?>" <?= $status===$k?'selected':'' ?>><?= $v ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-6 col-md-2"><input type="date" name="dari" class="form-control" value="<?= htmlspecialchars($dari) ?>"></div>
        <div class="col-6 col-md-2"><input type="date" name="sampai" class="form-control" value="<?= htmlspecialchars($sampai) ?>"></div>
        <div class="col-6 col-md-2 d-flex gap-2">
            <button class="btn btn-outline-secondary flex-grow-1"><i class="fa-solid fa-filter"></i> Filter</button>
        </div>
    </form>
</div>

<div class="card p-3">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h6 class="mb-0">Daftar Transaksi (<?= count($services) ?>)</h6>
        <a href="<?= BASE_URL ?>/service/form.php" class="btn btn-primary"><i class="fa-solid fa-plus"></i> Transaksi Baru</a>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr>
                <th>Invoice</th><th>Pelanggan</th><th>Perangkat</th><th>Masuk</th><th>Status</th><th>Bayar</th><th>Total</th><th class="no-print">Aksi</th>
            </tr></thead>
            <tbody>
            <?php foreach ($services as $s): ?>
                <?php
                    $daftarStatus = $s['daftar_status'] ? explode(',', $s['daftar_status']) : [];
                    $statusRingkas = ringkas_status_invoice($daftarStatus);
                ?>
                <tr>
                    <td class="fw-semibold"><?= htmlspecialchars($s['invoice_no']) ?></td>
                    <td><?= htmlspecialchars($s['nama_customer']) ?><br><small class="text-muted"><?= htmlspecialchars($s['telepon']) ?></small></td>
                    <td>
                        <?= htmlspecialchars($s['daftar_perangkat'] ?: '-') ?>
                        <?php if ($s['jumlah_perangkat'] > 1): ?>
                            <span class="badge bg-secondary badge-status"><?= $s['jumlah_perangkat'] ?> barang</span>
                        <?php endif; ?>
                    </td>
                    <td><?= tgl_indo($s['tanggal_masuk']) ?></td>
                    <td><span class="badge bg-<?= $statusColor[$statusRingkas] ?> badge-status"><?= $statusLabel[$statusRingkas] ?></span></td>
                    <td><span class="badge bg-<?= $bayarColor[$s['status_bayar']] ?> badge-status"><?= $bayarLabel[$s['status_bayar']] ?></span></td>
                    <td><?= rupiah($s['total_biaya']) ?></td>
                    <td class="no-print">
                        <div class="d-flex gap-1">
                            <a href="<?= BASE_URL ?>/service/detail.php?id=<?= $s['id'] ?>" class="btn btn-sm btn-outline-secondary" title="Detail"><i class="fa-solid fa-eye"></i></a>
                            <a href="<?= BASE_URL ?>/service/form.php?id=<?= $s['id'] ?>" class="btn btn-sm btn-outline-primary" title="Edit"><i class="fa-solid fa-pen"></i></a>
                            <a href="<?= BASE_URL ?>/service/delete.php?id=<?= $s['id'] ?>" class="btn btn-sm btn-outline-danger btn-delete" data-msg="Hapus transaksi ini beserta semua perangkat di dalamnya? Stok sparepart yang terpakai akan dikembalikan." title="Hapus"><i class="fa-solid fa-trash"></i></a>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (empty($services)): ?>
                <tr><td colspan="8" class="text-center text-muted py-3">Tidak ada transaksi ditemukan</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
