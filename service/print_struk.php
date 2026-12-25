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
    $itemStmt = $pdo->prepare("SELECT si.*, sp.nama FROM service_items si JOIN spareparts sp ON sp.id=si.sparepart_id WHERE si.service_device_id=?");
    $itemStmt->execute([$dev['id']]);
    $dev['items'] = $itemStmt->fetchAll();
}
unset($dev);

$sisaTagihan = max(0, $s['total_biaya'] - $s['jumlah_bayar']);
$settings = get_settings($pdo);

$statusLabel = ['diterima'=>'Diterima','proses'=>'Proses','menunggu_sparepart'=>'Tunggu Part','selesai'=>'Selesai','diambil'=>'Diambil','batal'=>'Batal'];
$bayarLabel = ['belum_lunas'=>'BELUM LUNAS','dp'=>'DP/SEBAGIAN','lunas'=>'LUNAS'];

$grandTotalJasa = 0;
$grandTotalPart = 0;
foreach ($devices as $dev) {
    $grandTotalJasa += (float)$dev['biaya_jasa'];
    $grandTotalPart += array_sum(array_column($dev['items'], 'subtotal'));
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Struk <?= htmlspecialchars($s['invoice_no']) ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
<style>
    body { background: #eee; font-family: 'Courier New', Courier, monospace; }
    .toolbar { max-width: 302px; margin: 0 auto 10px; }

    /* Kotak struk: padding kiri & kanan SENGAJA disamakan persis (12px),
       dan semua perataan kolom pakai flexbox (bukan spasi manual) supaya
       margin kiri-kanan selalu presisi sama, tidak bergantung font/browser. */
    .struk {
        width: 80mm;
        max-width: 302px;
        margin: 16px auto;
        background: #fff;
        padding: 10px 12px;
        font-size: 12px;
        line-height: 1.55;
        color: #000;
        box-sizing: border-box;
    }
    .center { text-align: center; }
    .bold { font-weight: 700; }
    .upper { text-transform: uppercase; }
    .garis { border-top: 1px dashed #000; margin: 6px 0; }
    .garis-tebal { border-top: 2px solid #000; margin: 6px 0; }
    .spacer { height: 6px; }

    /* Baris 2 kolom (label kiri, nilai kanan) - flexbox menjamin sisi kanan
       selalu benar-benar mepet ke tepi kanan kotak, presisi sama dgn kiri. */
    .baris {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 8px;
    }
    .baris .kiri { flex: 1 1 auto; word-break: break-word; min-width: 0; }
    .baris .kanan { flex: 0 0 auto; white-space: nowrap; text-align: right; }
    .indent { padding-left: 12px; }

    @media print {
        body { background: #fff; }
        .no-print { display: none !important; }
        .struk { width: 80mm; max-width: none; margin: 0; padding: 6px 8px; box-shadow: none; }
        @page { size: 80mm auto; margin: 0; }
    }
</style>
</head>
<body>

<div class="toolbar no-print d-flex gap-2">
    <a href="<?= BASE_URL ?>/service/detail.php?id=<?= $id ?>" class="btn btn-outline-secondary btn-sm"><i class="fa-solid fa-arrow-left"></i> Kembali</a>
    <button class="btn btn-primary btn-sm flex-grow-1" onclick="window.print()"><i class="fa-solid fa-print"></i> Cetak Struk</button>
</div>

<div class="struk">

    <div class="center bold upper"><?= htmlspecialchars($settings['nama_usaha']) ?></div>
    <?php if ($settings['alamat']): ?>
        <div class="center"><?= htmlspecialchars($settings['alamat']) ?></div>
    <?php endif; ?>
    <?php if ($settings['telepon']): ?>
        <div class="center">Telp: <?= htmlspecialchars($settings['telepon']) ?></div>
    <?php endif; ?>

    <div class="garis"></div>

    <div class="baris"><span class="kiri">No. Invoice</span><span class="kanan"><?= htmlspecialchars($s['invoice_no']) ?></span></div>
    <div class="baris"><span class="kiri">Tanggal</span><span class="kanan"><?= date('d/m/Y H:i', strtotime($s['tanggal_masuk'])) ?></span></div>
    <div class="baris"><span class="kiri">Pelanggan</span><span class="kanan"><?= htmlspecialchars($s['nama_customer']) ?></span></div>
    <?php if ($s['telepon']): ?>
        <div class="baris"><span class="kiri">No. HP</span><span class="kanan"><?= htmlspecialchars($s['telepon']) ?></span></div>
    <?php endif; ?>

    <div class="garis"></div>

    <?php foreach ($devices as $i => $dev): ?>
        <div class="bold upper"><?= ($i+1) . '. ' . htmlspecialchars(trim($dev['jenis_perangkat'] . ($dev['merk'] ? ' - '.$dev['merk'] : ''))) ?></div>
        <div class="indent">[<?= $statusLabel[$dev['status']] ?? htmlspecialchars($dev['status']) ?>]</div>
        <div class="baris indent"><span class="kiri">Jasa Service</span><span class="kanan"><?= rupiah($dev['biaya_jasa']) ?></span></div>
        <?php foreach ($dev['items'] as $it): ?>
            <div class="baris indent"><span class="kiri"><?= htmlspecialchars($it['nama']) ?> x<?= $it['qty'] ?></span><span class="kanan"><?= rupiah($it['subtotal']) ?></span></div>
        <?php endforeach; ?>
        <div class="spacer"></div>
    <?php endforeach; ?>

    <div class="garis"></div>

    <div class="baris"><span class="kiri">Total Jasa</span><span class="kanan"><?= rupiah($grandTotalJasa) ?></span></div>
    <div class="baris"><span class="kiri">Total Sparepart</span><span class="kanan"><?= rupiah($grandTotalPart) ?></span></div>
    <?php if ((float)$s['diskon_nominal'] > 0): ?>
        <div class="baris"><span class="kiri">Diskon</span><span class="kanan">-<?= rupiah($s['diskon_nominal']) ?></span></div>
    <?php endif; ?>

    <div class="garis-tebal"></div>

    <div class="baris bold"><span class="kiri">TOTAL</span><span class="kanan"><?= rupiah($s['total_biaya']) ?></span></div>
    <div class="baris"><span class="kiri">Dibayar</span><span class="kanan"><?= rupiah($s['jumlah_bayar']) ?></span></div>
    <div class="baris"><span class="kiri">Sisa</span><span class="kanan"><?= rupiah($sisaTagihan) ?></span></div>

    <div class="garis"></div>

    <div class="center bold"><?= 'Status: ' . ($bayarLabel[$s['status_bayar']] ?? htmlspecialchars($s['status_bayar'])) ?></div>

    <div class="garis"></div>

    <div class="center"><?= nl2br(htmlspecialchars($settings['catatan_invoice'] ?: 'Terima kasih telah menggunakan jasa kami.')) ?></div>

</div>

</body>
</html>
