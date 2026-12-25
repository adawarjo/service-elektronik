<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../auth.php';

$id = $_GET['id'] ?? null;
if (!$id) redirect('/service/index.php');

$stmt = $pdo->prepare("SELECT s.*, c.nama as nama_customer, c.telepon FROM services s JOIN customers c ON c.id=s.customer_id WHERE s.id=?");
$stmt->execute([$id]);
$s = $stmt->fetch();
if (!$s) redirect('/service/index.php');

$devStmt = $pdo->prepare("SELECT * FROM service_devices WHERE service_id=? ORDER BY urutan, id");
$devStmt->execute([$id]);
$devices = $devStmt->fetchAll();

foreach ($devices as &$dev) {
    $itemStmt = $pdo->prepare("SELECT COALESCE(SUM(subtotal),0) as total_item FROM service_items WHERE service_device_id=?");
    $itemStmt->execute([$dev['id']]);
    $totalItem = (float) $itemStmt->fetch()['total_item'];
    $dev['subtotal'] = (float)$dev['biaya_jasa'] + $totalItem;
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
<title>Invoice Ringkas <?= htmlspecialchars($s['invoice_no']) ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
    body { font-size: 14px; }
    .invoice-box { max-width: 650px; margin: 30px auto; padding: 30px; border: 1px solid #ddd; position: relative; overflow: hidden; }
    @media print { .no-print { display:none; } .invoice-box { border:none; margin:0; padding:0; } }

    .watermark-lunas {
        position: absolute;
        top: 45%;
        left: 50%;
        transform: translate(-50%, -50%) rotate(-30deg);
        font-size: 5.5rem;
        font-weight: 800;
        letter-spacing: 0.4rem;
        color: rgba(22, 163, 74, 0.28);
        border: 0.5rem solid rgba(22, 163, 74, 0.28);
        border-radius: 1rem;
        padding: 0.5rem 1.5rem;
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
                <img src="<?= BASE_URL ?>/uploads/<?= htmlspecialchars($settings['logo']) ?>" alt="Logo" style="width:44px;height:44px;object-fit:cover;border-radius:8px;">
            <?php endif; ?>
            <div>
                <h5 class="mb-0 fw-bold"><?= htmlspecialchars($settings['nama_usaha']) ?></h5>
                <small class="text-muted"><?= htmlspecialchars($settings['alamat'] ?: '') ?></small>
            </div>
        </div>
        <div class="text-end">
            <h6 class="mb-0">INVOICE</h6>
            <span class="small"><?= htmlspecialchars($s['invoice_no']) ?></span>
        </div>
    </div>

    <div class="row mb-3 small">
        <div class="col-6">
            <b>Pelanggan:</b> <?= htmlspecialchars($s['nama_customer']) ?><br>
            <?= htmlspecialchars($s['telepon']) ?>
        </div>
        <div class="col-6 text-end">
            <b>Tanggal:</b> <?= tgl_indo($s['tanggal_masuk']) ?>
        </div>
    </div>

    <table class="table table-bordered table-sm">
        <thead>
            <tr>
                <th>Nama Perangkat</th>
                <th>No. Seri</th>
                <th class="text-end">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($devices as $dev): ?>
            <tr>
                <td><?= htmlspecialchars($dev['jenis_perangkat']) ?> <?= $dev['merk'] ? '- '.htmlspecialchars($dev['merk']) : '' ?></td>
                <td><?= htmlspecialchars($dev['nomor_seri'] ?: '-') ?></td>
                <td class="text-end"><?= rupiah($dev['subtotal']) ?></td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($devices)): ?>
            <tr><td colspan="3" class="text-center text-muted">Tidak ada perangkat</td></tr>
            <?php endif; ?>
        </tbody>
        <tfoot>
            <?php if ((float)$s['diskon_nominal'] > 0): ?>
            <tr><td colspan="2" class="text-end">Diskon</td><td class="text-end">- <?= rupiah($s['diskon_nominal']) ?></td></tr>
            <?php endif; ?>
            <tr class="fw-bold"><td colspan="2" class="text-end">TOTAL SEMUANYA</td><td class="text-end"><?= rupiah($s['total_biaya']) ?></td></tr>
            <tr><td colspan="2" class="text-end">Sudah Dibayar</td><td class="text-end"><?= rupiah($s['jumlah_bayar']) ?></td></tr>
            <tr class="fw-bold"><td colspan="2" class="text-end">Sisa Tagihan</td><td class="text-end"><?= rupiah($sisaTagihan) ?></td></tr>
        </tfoot>
    </table>

    <p class="text-muted small mt-4 mb-0"><?= nl2br(htmlspecialchars($settings['catatan_invoice'] ?: 'Terima kasih telah menggunakan jasa service kami.')) ?></p>
</div>
</body>
</html>
