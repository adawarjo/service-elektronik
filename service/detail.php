<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../auth.php';

$id = $_GET['id'] ?? null;
if (!$id) redirect('/service/index.php');

$stmt = $pdo->prepare("SELECT s.*, c.nama as nama_customer, c.telepon, c.alamat FROM services s JOIN customers c ON c.id=s.customer_id WHERE s.id=?");
$stmt->execute([$id]);
$s = $stmt->fetch();
if (!$s) { set_flash('danger', 'Transaksi tidak ditemukan.'); redirect('/service/index.php'); }

$devStmt = $pdo->prepare("SELECT * FROM service_devices WHERE service_id=? ORDER BY urutan, id");
$devStmt->execute([$id]);
$devices = $devStmt->fetchAll();

foreach ($devices as &$dev) {
    $itemStmt = $pdo->prepare("SELECT si.*, sp.nama, sp.kode FROM service_items si JOIN spareparts sp ON sp.id=si.sparepart_id WHERE si.service_device_id=?");
    $itemStmt->execute([$dev['id']]);
    $dev['items'] = $itemStmt->fetchAll();
}
unset($dev);

$payStmt = $pdo->prepare("SELECT * FROM payments WHERE service_id=? ORDER BY tanggal DESC");
$payStmt->execute([$id]);
$payments = $payStmt->fetchAll();

$statusColor = status_perangkat_color();
$statusLabel = status_perangkat_label();
$bayarColor = ['belum_lunas'=>'danger','dp'=>'warning','lunas'=>'success'];
$bayarLabel = ['belum_lunas'=>'Belum Lunas','dp'=>'DP / Sebagian','lunas'=>'Lunas'];

$statusRingkas = ringkas_status_invoice(array_column($devices, 'status'));
$sisaTagihan = $s['total_biaya'] - $s['jumlah_bayar'];
$today = date('Y-m-d');

$page_title = 'Detail Transaksi'; $active = 'service';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 no-print">
    <a href="<?= BASE_URL ?>/service/index.php" class="btn btn-outline-secondary"><i class="fa-solid fa-arrow-left"></i> Kembali</a>
    <div class="d-flex gap-2">
        <div class="dropdown">
            <button class="btn btn-outline-primary dropdown-toggle" type="button" data-bs-toggle="dropdown">
                <i class="fa-solid fa-print"></i> Cetak Invoice
            </button>
            <ul class="dropdown-menu dropdown-menu-end">
                <li><a class="dropdown-item" href="<?= BASE_URL ?>/service/print.php?id=<?= $id ?>"><i class="fa-solid fa-file-lines"></i> Invoice Detail (lengkap per perangkat)</a></li>
                <li><a class="dropdown-item" href="<?= BASE_URL ?>/service/print_ringkas.php?id=<?= $id ?>"><i class="fa-solid fa-file-invoice"></i> Invoice Ringkas (rekapan)</a></li>
                <li><a class="dropdown-item" href="<?= BASE_URL ?>/service/print_tte.php?id=<?= $id ?>"><i class="fa-solid fa-qrcode"></i> Invoice + TTE (QR verifikasi)</a></li>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item" href="<?= BASE_URL ?>/service/print_struk.php?id=<?= $id ?>"><i class="fa-solid fa-receipt"></i> Struk 80mm (printer thermal)</a></li>
            </ul>
        </div>
        <a href="<?= BASE_URL ?>/service/form.php?id=<?= $id ?>" class="btn btn-primary"><i class="fa-solid fa-pen"></i> Edit</a>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-8">
        <div class="card p-4 mb-3">
            <div class="d-flex justify-content-between align-items-start flex-wrap mb-3">
                <div>
                    <h5 class="mb-0"><?= htmlspecialchars($s['invoice_no']) ?></h5>
                    <small class="text-muted">Masuk: <?= tgl_indo($s['tanggal_masuk']) ?><?= $s['tanggal_selesai'] ? ' &bull; Selesai: '.tgl_indo($s['tanggal_selesai']) : '' ?></small>
                </div>
                <div class="text-end">
                    <span class="badge bg-<?= $statusColor[$statusRingkas] ?> badge-status fs-6"><?= $statusLabel[$statusRingkas] ?></span>
                    <br><span class="badge bg-<?= $bayarColor[$s['status_bayar']] ?> badge-status mt-1"><?= $bayarLabel[$s['status_bayar']] ?></span>
                </div>
            </div>
            <hr>
            <div class="row g-3">
                <div class="col-md-6">
                    <small class="text-muted d-block">Pelanggan</small>
                    <b><?= htmlspecialchars($s['nama_customer']) ?></b><br>
                    <?= htmlspecialchars($s['telepon']) ?>
                </div>
                <div class="col-md-6">
                    <small class="text-muted d-block">Jumlah Perangkat</small>
                    <b><?= count($devices) ?> barang</b>
                </div>
                <?php if ($s['catatan']): ?>
                <div class="col-12">
                    <small class="text-muted d-block">Catatan Umum</small>
                    <?= nl2br(htmlspecialchars($s['catatan'])) ?>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <h6 class="mb-2"><i class="fa-solid fa-toolbox"></i> Perangkat yang Diservis</h6>
        <?php foreach ($devices as $i => $dev): ?>
            <?php
                $garansiSampai = null; $garansiAktif = false;
                if ($dev['garansi_hari'] > 0 && $dev['tanggal_selesai']) {
                    $garansiSampai = date('Y-m-d', strtotime($dev['tanggal_selesai'] . " +{$dev['garansi_hari']} days"));
                    $garansiAktif = $garansiSampai >= $today;
                }
                $totalSparepartDev = array_sum(array_column($dev['items'], 'subtotal'));
            ?>
            <div class="card p-4 mb-3">
                <div class="d-flex justify-content-between align-items-start flex-wrap mb-2">
                    <h6 class="mb-0">#<?= $i+1 ?> &mdash; <?= htmlspecialchars($dev['jenis_perangkat']) ?> <?= $dev['merk'] ? '- '.htmlspecialchars($dev['merk']) : '' ?></h6>
                    <span class="badge bg-<?= $statusColor[$dev['status']] ?> badge-status"><?= $statusLabel[$dev['status']] ?></span>
                </div>
                <div class="row g-2 small">
                    <?php if ($dev['nomor_seri']): ?>
                        <div class="col-md-6"><span class="text-muted">No. Seri:</span> <?= htmlspecialchars($dev['nomor_seri']) ?></div>
                    <?php endif; ?>
                    <div class="col-md-6"><span class="text-muted">Teknisi:</span> <?= htmlspecialchars($dev['teknisi'] ?: '-') ?></div>
                    <div class="col-md-6"><span class="text-muted">Tanggal Selesai:</span> <?= tgl_indo($dev['tanggal_selesai']) ?></div>
                    <div class="col-md-6">
                        <span class="text-muted">Garansi:</span>
                        <?php if ($dev['garansi_hari'] > 0): ?>
                            <?= $dev['garansi_hari'] ?> hari
                            <?php if ($garansiSampai): ?>
                                <span class="badge <?= $garansiAktif ? 'bg-success' : 'bg-secondary' ?> badge-status">
                                    <?= $garansiAktif ? 'Aktif s/d ' . tgl_indo($garansiSampai) : 'Habis' ?>
                                </span>
                            <?php endif; ?>
                        <?php else: ?>
                            <span class="text-muted">Tanpa garansi</span>
                        <?php endif; ?>
                    </div>
                    <div class="col-12 mt-1"><span class="text-muted">Keluhan:</span> <?= nl2br(htmlspecialchars($dev['kerusakan'])) ?></div>
                    <?php if ($dev['catatan']): ?>
                        <div class="col-12"><span class="text-muted">Catatan:</span> <?= htmlspecialchars($dev['catatan']) ?></div>
                    <?php endif; ?>
                </div>

                <?php if (!empty($dev['items'])): ?>
                <div class="table-responsive mt-3">
                    <table class="table table-sm mb-0">
                        <thead><tr><th>Sparepart</th><th>Qty</th><th>Harga</th><th>Subtotal</th></tr></thead>
                        <tbody>
                        <?php foreach ($dev['items'] as $it): ?>
                            <tr>
                                <td><?= htmlspecialchars($it['nama']) ?> <small class="text-muted">(<?= htmlspecialchars($it['kode']) ?>)</small></td>
                                <td><?= $it['qty'] ?></td>
                                <td><?= rupiah($it['harga_satuan']) ?></td>
                                <td><?= rupiah($it['subtotal']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>

                <div class="d-flex justify-content-between border-top pt-2 mt-2 small">
                    <span>Biaya Jasa: <?= rupiah($dev['biaya_jasa']) ?></span>
                    <span>Sparepart: <?= rupiah($totalSparepartDev) ?></span>
                    <span class="fw-semibold">Subtotal: <?= rupiah($dev['biaya_jasa'] + $totalSparepartDev) ?></span>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="col-lg-4">
        <div class="card p-4 mb-3">
            <h6 class="mb-3">Ringkasan Biaya Invoice</h6>
            <div class="d-flex justify-content-between py-1"><span>Total Biaya Jasa</span><span><?= rupiah($s['total_jasa']) ?></span></div>
            <div class="d-flex justify-content-between py-1"><span>Total Sparepart</span><span><?= rupiah($s['total_sparepart']) ?></span></div>
            <div class="d-flex justify-content-between py-1 text-danger"><span>Diskon (<?= $s['diskon_persen'] ?>%)</span><span>- <?= rupiah($s['diskon_nominal']) ?></span></div>
            <div class="d-flex justify-content-between fw-bold fs-5 border-top pt-2"><span>Total</span><span class="text-primary"><?= rupiah($s['total_biaya']) ?></span></div>
            <div class="d-flex justify-content-between py-1 mt-2"><span>Sudah Dibayar</span><span class="text-success"><?= rupiah($s['jumlah_bayar']) ?></span></div>
            <div class="d-flex justify-content-between py-1 fw-semibold"><span>Sisa Tagihan</span><span class="<?= $sisaTagihan > 0 ? 'text-danger' : '' ?>"><?= rupiah(max(0,$sisaTagihan)) ?></span></div>
        </div>

        <div class="card p-4">
            <h6 class="mb-3">Riwayat Pembayaran</h6>
            <?php foreach ($payments as $p): ?>
                <div class="d-flex justify-content-between border-bottom py-2">
                    <div>
                        <b><?= rupiah($p['jumlah']) ?></b><br>
                        <small class="text-muted"><?= tgl_indo($p['tanggal'], true) ?></small>
                    </div>
                    <span class="badge bg-light text-dark align-self-center"><?= ucfirst($p['metode']) ?></span>
                </div>
            <?php endforeach; ?>
            <?php if (empty($payments)): ?>
                <p class="text-muted mb-0">Belum ada pembayaran tercatat.</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
