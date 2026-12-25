<?php
// SENGAJA hanya require config.php (BUKAN auth.php) — halaman ini publik,
// diakses pelanggan lewat scan QR code di invoice, tanpa perlu login.
require_once __DIR__ . '/config.php';

$token = $_GET['token'] ?? '';
$settings = get_settings($pdo);

$s = null;
$devices = [];
if ($token !== '') {
    $stmt = $pdo->prepare("
        SELECT s.*, c.nama as nama_customer, c.telepon
        FROM services s JOIN customers c ON c.id = s.customer_id
        WHERE s.verify_token = ?
    ");
    $stmt->execute([$token]);
    $s = $stmt->fetch();

    if ($s) {
        $devStmt = $pdo->prepare("SELECT * FROM service_devices WHERE service_id=? ORDER BY urutan, id");
        $devStmt->execute([$s['id']]);
        $devices = $devStmt->fetchAll();
        foreach ($devices as &$dev) {
            $itemStmt = $pdo->prepare("SELECT COALESCE(SUM(subtotal),0) as total_item FROM service_items WHERE service_device_id=?");
            $itemStmt->execute([$dev['id']]);
            $dev['subtotal'] = (float)$dev['biaya_jasa'] + (float)$itemStmt->fetch()['total_item'];
        }
        unset($dev);
    }
}

$statusLabel = ['diterima'=>'Diterima','proses'=>'Proses','menunggu_sparepart'=>'Menunggu Sparepart','selesai'=>'Selesai','diambil'=>'Sudah Diambil','batal'=>'Batal'];
$bayarLabel = ['belum_lunas'=>'Belum Lunas','dp'=>'DP / Sebagian','lunas'=>'LUNAS'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Verifikasi Invoice - <?= htmlspecialchars($settings['nama_usaha']) ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
<style>
    body { background: #f4f6fb; padding: 20px 0; }
    .verify-card { max-width: 600px; margin: 0 auto; }
    .badge-valid { background: #16a34a; }
    .badge-invalid { background: #dc2626; }
</style>
</head>
<body>
<div class="container">
<div class="verify-card">

    <?php if (!$s): ?>
        <div class="card p-4 text-center">
            <i class="fa-solid fa-circle-xmark text-danger" style="font-size:3rem;"></i>
            <h5 class="mt-3">Invoice Tidak Ditemukan</h5>
            <p class="text-muted mb-0">Kode verifikasi tidak valid atau invoice tidak ditemukan dalam sistem kami. Pastikan Anda memindai QR code yang tertera pada invoice asli.</p>
        </div>
    <?php else: ?>
        <div class="card p-4 mb-3">
            <div class="text-center mb-3">
                <i class="fa-solid fa-circle-check text-success" style="font-size:3rem;"></i>
                <h5 class="mt-2 mb-0">Invoice Terverifikasi Asli</h5>
                <small class="text-muted">Dokumen ini tercatat resmi di sistem <?= htmlspecialchars($settings['nama_usaha']) ?></small>
            </div>
            <hr>
            <div class="row g-2 small">
                <div class="col-6"><span class="text-muted">No. Invoice</span><br><b><?= htmlspecialchars($s['invoice_no']) ?></b></div>
                <div class="col-6"><span class="text-muted">Tanggal Masuk</span><br><b><?= tgl_indo($s['tanggal_masuk']) ?></b></div>
                <div class="col-6"><span class="text-muted">Pelanggan</span><br><b><?= htmlspecialchars($s['nama_customer']) ?></b></div>
                <div class="col-6"><span class="text-muted">Status Bayar</span><br>
                    <span class="badge <?= $s['status_bayar']==='lunas' ? 'badge-valid' : 'bg-warning text-dark' ?>"><?= $bayarLabel[$s['status_bayar']] ?></span>
                </div>
            </div>
        </div>

        <div class="card p-4 mb-3">
            <h6 class="mb-3">Perangkat yang Diservis</h6>
            <div class="table-responsive">
                <table class="table table-sm">
                    <thead><tr><th>Perangkat</th><th>Status</th><th class="text-end">Subtotal</th></tr></thead>
                    <tbody>
                    <?php foreach ($devices as $dev): ?>
                        <tr>
                            <td><?= htmlspecialchars($dev['jenis_perangkat']) ?> <?= $dev['merk'] ? '- '.htmlspecialchars($dev['merk']) : '' ?></td>
                            <td><span class="badge bg-secondary"><?= $statusLabel[$dev['status']] ?></span></td>
                            <td class="text-end"><?= rupiah($dev['subtotal']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr class="fw-bold"><td colspan="2" class="text-end">TOTAL</td><td class="text-end"><?= rupiah($s['total_biaya']) ?></td></tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <p class="text-center text-muted small">
            <i class="fa-solid fa-shield-halved"></i> Halaman ini menampilkan data resmi dari sistem kami sebagai bukti keaslian invoice.<br>
            Kode verifikasi: <code><?= htmlspecialchars(substr($s['verify_token'], 0, 16)) ?>...</code>
        </p>
    <?php endif; ?>

</div>
</div>
</body>
</html>
