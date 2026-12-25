<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../auth.php';

$search = trim($_GET['q'] ?? '');
$customer_id = $_GET['customer_id'] ?? '';

$selectedCustomer = null;
if ($customer_id) {
    $stmt = $pdo->prepare("SELECT * FROM customers WHERE id=?");
    $stmt->execute([$customer_id]);
    $selectedCustomer = $stmt->fetch();
}

$rows = [];
if ($search !== '' || $customer_id) {
    $sql = "
        SELECT sd.*, s.invoice_no, s.id as service_id, s.tanggal_masuk, s.total_biaya,
               c.nama as nama_customer, c.telepon, c.id as cust_id
        FROM service_devices sd
        JOIN services s ON s.id = sd.service_id
        JOIN customers c ON c.id = s.customer_id
        WHERE 1=1
    ";
    $params = [];
    if ($customer_id) {
        $sql .= " AND c.id = ?";
        $params[] = $customer_id;
    } elseif ($search !== '') {
        $sql .= " AND (c.nama LIKE ? OR c.telepon LIKE ? OR sd.jenis_perangkat LIKE ? OR sd.merk LIKE ? OR s.invoice_no LIKE ? OR sd.nomor_seri LIKE ?)";
        $params = array_merge($params, ["%$search%","%$search%","%$search%","%$search%","%$search%","%$search%"]);
    }
    $sql .= " ORDER BY s.tanggal_masuk DESC, s.id DESC, sd.urutan";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();
}

$statusColor = status_perangkat_color();
$statusLabel = status_perangkat_label();

// hitung status garansi tiap baris perangkat
$today = date('Y-m-d');
foreach ($rows as &$r) {
    $r['garansi_status'] = 'tidak_ada'; // tidak_ada | aktif | habis
    if ($r['garansi_hari'] > 0 && $r['tanggal_selesai']) {
        $sampai = date('Y-m-d', strtotime($r['tanggal_selesai'] . " +{$r['garansi_hari']} days"));
        $r['garansi_sampai'] = $sampai;
        $r['garansi_status'] = $sampai >= $today ? 'aktif' : 'habis';
    }
}
unset($r);

// ringkasan per pelanggan: hitung dari invoice unik (bukan per-baris perangkat) agar tidak dobel hitung
$uniqueInvoices = [];
foreach ($rows as $r) {
    $uniqueInvoices[$r['service_id']] = (float) $r['total_biaya'];
}
$totalKunjungan = count($uniqueInvoices);
$totalNilai = array_sum($uniqueInvoices);

$page_title = 'Riwayat Service'; $active = 'riwayat';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="card p-3 mb-3">
    <form class="row g-2" method="GET" id="formRiwayat">
        <div class="col-md-8">
            <div class="input-group">
                <input type="text" name="q" id="inputCariRiwayat" class="form-control" placeholder="Cari nama, telepon, invoice, perangkat, atau nomor seri..." value="<?= htmlspecialchars($search) ?>" <?= $customer_id ? 'disabled' : '' ?>>
                <button type="button" class="btn btn-outline-secondary" title="Scan nomor seri/barcode" onclick="openScanner(function(t){ document.getElementById('inputCariRiwayat').value = t; document.getElementById('formRiwayat').submit(); })">
                    <i class="fa-solid fa-barcode"></i>
                </button>
            </div>
        </div>
        <div class="col-md-4">
            <button class="btn btn-primary w-100"><i class="fa-solid fa-search"></i> Cari Riwayat</button>
        </div>
    </form>
    <?php if ($customer_id): ?>
        <div class="mt-2">
            <span class="badge bg-primary">Filter: <?= htmlspecialchars($selectedCustomer['nama'] ?? '') ?></span>
            <a href="<?= BASE_URL ?>/riwayat/index.php" class="btn btn-sm btn-link">Hapus filter</a>
        </div>
    <?php endif; ?>
</div>

<?php if ($search === '' && !$customer_id): ?>
    <div class="card p-5 text-center text-muted">
        <i class="fa-solid fa-clock-rotate-left fs-1 mb-3"></i>
        <p class="mb-0">Masukkan nama, telepon, invoice, jenis perangkat, atau nomor seri untuk mencari riwayat service pelanggan.</p>
        <p class="mb-0 small">Tekan ikon <i class="fa-solid fa-barcode"></i> untuk scan nomor seri/barcode langsung dari kamera. Berguna untuk cek histori servis & status garansi saat pelanggan lama datang kembali.</p>
    </div>
<?php else: ?>

    <?php if ($selectedCustomer): ?>
    <div class="card p-4 mb-3">
        <div class="row g-3">
            <div class="col-md-6">
                <small class="text-muted d-block">Pelanggan</small>
                <b class="fs-5"><?= htmlspecialchars($selectedCustomer['nama']) ?></b><br>
                <?= htmlspecialchars($selectedCustomer['telepon']) ?><br>
                <small class="text-muted"><?= htmlspecialchars($selectedCustomer['alamat'] ?: '') ?></small>
            </div>
            <div class="col-md-3">
                <small class="text-muted d-block">Total Kunjungan (Invoice)</small>
                <b class="fs-5"><?= $totalKunjungan ?>x</b>
            </div>
            <div class="col-md-3">
                <small class="text-muted d-block">Total Nilai Transaksi</small>
                <b class="fs-5"><?= rupiah($totalNilai) ?></b>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <div class="card p-3">
        <h6 class="mb-3">Riwayat Perangkat Ditemukan (<?= count($rows) ?>)</h6>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead><tr>
                    <th>Invoice</th><th>Tanggal</th><th>Pelanggan</th><th>Perangkat</th><th>No. Seri</th><th>Kerusakan</th><th>Status</th><th>Garansi</th><th class="no-print"></th>
                </tr></thead>
                <tbody>
                <?php foreach ($rows as $r): ?>
                    <tr>
                        <td class="fw-semibold"><?= htmlspecialchars($r['invoice_no']) ?></td>
                        <td><?= tgl_indo($r['tanggal_masuk']) ?></td>
                        <td>
                            <?= htmlspecialchars($r['nama_customer']) ?>
                            <?php if (!$customer_id): ?>
                                <br><a href="<?= BASE_URL ?>/riwayat/index.php?customer_id=<?= $r['cust_id'] ?>" class="small">Lihat semua riwayat</a>
                            <?php endif; ?>
                        </td>
                        <td><?= htmlspecialchars($r['jenis_perangkat']) ?> <?= $r['merk'] ? '('.htmlspecialchars($r['merk']).')' : '' ?></td>
                        <td class="small"><?= htmlspecialchars($r['nomor_seri'] ?: '-') ?></td>
                        <td class="small text-muted" style="max-width:220px;"><?= htmlspecialchars(mb_strimwidth($r['kerusakan'], 0, 60, '...')) ?></td>
                        <td><span class="badge bg-<?= $statusColor[$r['status']] ?> badge-status"><?= $statusLabel[$r['status']] ?></span></td>
                        <td>
                            <?php if ($r['garansi_status'] === 'aktif'): ?>
                                <span class="badge bg-success badge-status" title="Berlaku s/d <?= tgl_indo($r['garansi_sampai']) ?>"><i class="fa-solid fa-shield-halved"></i> Aktif s/d <?= tgl_indo($r['garansi_sampai']) ?></span>
                            <?php elseif ($r['garansi_status'] === 'habis'): ?>
                                <span class="badge bg-secondary badge-status">Garansi Habis</span>
                            <?php else: ?>
                                <span class="text-muted small">-</span>
                            <?php endif; ?>
                        </td>
                        <td class="no-print">
                            <a href="<?= BASE_URL ?>/service/detail.php?id=<?= $r['service_id'] ?>" class="btn btn-sm btn-outline-secondary" title="Detail Invoice"><i class="fa-solid fa-eye"></i></a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($rows)): ?>
                    <tr><td colspan="9" class="text-center text-muted py-3">Tidak ada riwayat ditemukan</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/scanner_modal.php'; ?>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
