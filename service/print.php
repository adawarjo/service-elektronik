<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../auth.php';

$id = $_GET['id'] ?? null;
if (!$id) redirect('/service/index.php');

$stmt = $pdo->prepare("SELECT s.*, c.nama as nama_customer, c.telepon, c.alamat FROM services s JOIN customers c ON c.id=s.customer_id WHERE s.id=?");
$stmt->execute([$id]);
$s = $stmt->fetch();
if (!$s) redirect('/service/index.php');

$devStmt = $pdo->prepare("SELECT * FROM service_devices WHERE service_id=? ORDER BY urutan, id");
$devStmt->execute([$id]);
$devices = $devStmt->fetchAll();

foreach ($devices as &$dev) {
    $itemStmt = $pdo->prepare("SELECT si.*, sp.nama FROM service_items si JOIN spareparts sp ON sp.id=si.sparepart_id WHERE si.service_device_id=?");
    $itemStmt->execute([$dev['id']]);
    $dev['items'] = $itemStmt->fetchAll();
    $dev['garansi_sampai'] = null;
    if ($dev['garansi_hari'] > 0 && $dev['tanggal_selesai']) {
        $dev['garansi_sampai'] = date('Y-m-d', strtotime($dev['tanggal_selesai'] . " +{$dev['garansi_hari']} days"));
    }
}
unset($dev);

$sisaTagihan = max(0, $s['total_biaya'] - $s['jumlah_bayar']);
$settings = get_settings($pdo);
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Invoice <?= htmlspecialchars($s['invoice_no']) ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
    body { font-size: 14px; }
    .invoice-box { max-width: 800px; margin: 30px auto; padding: 30px; border: 1px solid #ddd; position: relative; overflow: hidden; }
    @media print { .no-print { display:none; } .invoice-box { border:none; margin:0; padding:0; } .device-block { page-break-inside: avoid; } }

    .watermark-lunas {
        position: absolute;
        top: 45%;
        left: 50%;
        transform: translate(-50%, -50%) rotate(-30deg);
        font-size: 6.5rem;
        font-weight: 800;
        letter-spacing: 0.4rem;
        color: rgba(22, 163, 74, 0.28);
        border: 0.6rem solid rgba(22, 163, 74, 0.28);
        border-radius: 1rem;
        padding: 0.5rem 2rem;
        white-space: nowrap;
        pointer-events: none;
        user-select: none;
        z-index: 999;
    }
</style>
</head>
<body>
<div class="invoice-box">
    <?php if ($s['status_bayar'] === 'lunas'): ?>
        <div class="watermark-lunas">LUNAS</div>
    <?php endif; ?>
    <div class="text-end no-print mb-3">
        <a href="<?= BASE_URL ?>/service/detail.php?id=<?= $id ?>" class="btn btn-outline-secondary"><i class="fa-solid fa-arrow-left"></i> Kembali</a>
        <button class="btn btn-primary" onclick="window.print()"><i class="fa-solid fa-print"></i> Cetak</button>
    </div>
    <div class="d-flex justify-content-between border-bottom pb-3 mb-3">
        <div class="d-flex align-items-center gap-2">
            <?php if ($settings['logo']): ?>
                <img src="<?= BASE_URL ?>/uploads/<?= htmlspecialchars($settings['logo']) ?>" alt="Logo" style="width:48px;height:48px;object-fit:cover;border-radius:8px;">
            <?php endif; ?>
            <div>
                <h4 class="mb-0 fw-bold"><?= htmlspecialchars($settings['nama_usaha']) ?></h4>
                <small class="text-muted">
                    <?= htmlspecialchars($settings['alamat'] ?: '') ?><br>
                    <?php if ($settings['telepon']): ?>Telp: <?= htmlspecialchars($settings['telepon']) ?><?php endif; ?>
                    <?php if ($settings['whatsapp']): ?> &bull; WA: <?= htmlspecialchars($settings['whatsapp']) ?><?php endif; ?>
                </small>
            </div>
        </div>
        <div class="text-end">
            <h5 class="mb-0">INVOICE</h5>
            <span><?= htmlspecialchars($s['invoice_no']) ?></span>
        </div>
    </div>

    <div class="row mb-3">
        <div class="col-6">
            <b>Pelanggan:</b><br>
            <?= htmlspecialchars($s['nama_customer']) ?><br>
            <?= htmlspecialchars($s['telepon']) ?><br>
            <?= htmlspecialchars($s['alamat'] ?: '') ?>
        </div>
        <div class="col-6 text-end">
            <b>Tanggal Masuk:</b> <?= tgl_indo($s['tanggal_masuk']) ?><br>
            <b>Tanggal Selesai:</b> <?= tgl_indo($s['tanggal_selesai']) ?><br>
            <b>Jumlah Perangkat:</b> <?= count($devices) ?> barang
        </div>
    </div>

    <?php foreach ($devices as $i => $dev): ?>
        <?php $totalSparepartDev = array_sum(array_column($dev['items'], 'subtotal')); ?>
        <div class="device-block mb-3">
            <table class="table table-bordered table-sm mb-1">
                <tr><td width="180"><b>Perangkat #<?= $i+1 ?></b></td><td><?= htmlspecialchars($dev['jenis_perangkat']) ?> <?= $dev['merk'] ? '- '.htmlspecialchars($dev['merk']) : '' ?></td></tr>
                <?php if (!empty($dev['nomor_seri'])): ?>
                <tr><td><b>No. Seri / IMEI</b></td><td><?= htmlspecialchars($dev['nomor_seri']) ?></td></tr>
                <?php endif; ?>
                <tr><td><b>Keluhan</b></td><td><?= nl2br(htmlspecialchars($dev['kerusakan'])) ?></td></tr>
            </table>
            <table class="table table-bordered table-sm">
                <thead><tr><th>Deskripsi</th><th class="text-end">Qty</th><th class="text-end">Harga</th><th class="text-end">Subtotal</th></tr></thead>
                <tbody>
                    <tr><td>Biaya Jasa Service</td><td class="text-end">1</td><td class="text-end"><?= rupiah($dev['biaya_jasa']) ?></td><td class="text-end"><?= rupiah($dev['biaya_jasa']) ?></td></tr>
                    <?php foreach ($dev['items'] as $it): ?>
                    <tr><td><?= htmlspecialchars($it['nama']) ?></td><td class="text-end"><?= $it['qty'] ?></td><td class="text-end"><?= rupiah($it['harga_satuan']) ?></td><td class="text-end"><?= rupiah($it['subtotal']) ?></td></tr>
                    <?php endforeach; ?>
                    <tr class="fw-semibold"><td colspan="3" class="text-end">Subtotal Perangkat Ini</td><td class="text-end"><?= rupiah($dev['biaya_jasa'] + $totalSparepartDev) ?></td></tr>
                </tbody>
            </table>
            <?php if ($dev['garansi_hari'] > 0): ?>
            <div class="alert alert-info py-2 mb-0">
                <b>Garansi:</b> <?= $dev['garansi_hari'] ?> hari <?= $dev['garansi_sampai'] ? '(berlaku s/d ' . tgl_indo($dev['garansi_sampai']) . ')' : '' ?>
            </div>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>

    <table class="table table-bordered table-sm">
        <tfoot>
            <tr><td colspan="3" class="text-end">Total Biaya Jasa (semua perangkat)</td><td class="text-end"><?= rupiah($s['total_jasa']) ?></td></tr>
            <tr><td colspan="3" class="text-end">Total Sparepart (semua perangkat)</td><td class="text-end"><?= rupiah($s['total_sparepart']) ?></td></tr>
            <tr><td colspan="3" class="text-end">Diskon (<?= $s['diskon_persen'] ?>%)</td><td class="text-end">- <?= rupiah($s['diskon_nominal']) ?></td></tr>
            <tr class="fw-bold"><td colspan="3" class="text-end">TOTAL</td><td class="text-end"><?= rupiah($s['total_biaya']) ?></td></tr>
            <tr><td colspan="3" class="text-end">Sudah Dibayar</td><td class="text-end"><?= rupiah($s['jumlah_bayar']) ?></td></tr>
            <tr class="fw-bold"><td colspan="3" class="text-end">Sisa Tagihan</td><td class="text-end"><?= rupiah($sisaTagihan) ?></td></tr>
        </tfoot>
    </table>

    <p class="text-muted small mt-4"><?= nl2br(htmlspecialchars($settings['catatan_invoice'] ?: 'Terima kasih telah menggunakan jasa service kami.')) ?></p>

    <div class="row mt-5">
        <div class="col-6 text-center">Pelanggan<br><br><br>(...........................)</div>
        <div class="col-6 text-center">Teknisi / Admin<br><br><br>(...........................)</div>
    </div>
</div>
</body>
</html>
