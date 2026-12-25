<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth.php';

// ===== STATISTIK =====
$totalService = $pdo->query("SELECT COUNT(*) c FROM services")->fetch()['c'];
$serviceProses = $pdo->query("SELECT COUNT(DISTINCT service_id) c FROM service_devices WHERE status IN ('diterima','proses','menunggu_sparepart')")->fetch()['c'];
$serviceSelesai = $pdo->query("SELECT COUNT(DISTINCT service_id) c FROM service_devices WHERE status IN ('selesai','diambil')")->fetch()['c'];

$pendapatanBulanIni = $pdo->query("SELECT COALESCE(SUM(total_biaya),0) t FROM services WHERE MONTH(tanggal_masuk)=MONTH(CURDATE()) AND YEAR(tanggal_masuk)=YEAR(CURDATE())")->fetch()['t'];
$piutang = $pdo->query("SELECT COALESCE(SUM(total_biaya - jumlah_bayar),0) t FROM services WHERE status_bayar != 'lunas'")->fetch()['t'];

$stokMenipis = $pdo->query("SELECT COUNT(*) c FROM spareparts WHERE stok <= stok_minimum")->fetch()['c'];

// grafik pendapatan 6 bulan terakhir
$grafik = $pdo->query("
    SELECT DATE_FORMAT(tanggal_masuk,'%Y-%m') bln, SUM(total_biaya) total
    FROM services
    WHERE tanggal_masuk >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
    GROUP BY bln ORDER BY bln
")->fetchAll();

$labelBulan = []; $dataBulan = [];
$bulanIndo = ['01'=>'Jan','02'=>'Feb','03'=>'Mar','04'=>'Apr','05'=>'Mei','06'=>'Jun','07'=>'Jul','08'=>'Agu','09'=>'Sep','10'=>'Okt','11'=>'Nov','12'=>'Des'];
foreach ($grafik as $g) {
    $parts = explode('-', $g['bln']);
    $labelBulan[] = $bulanIndo[$parts[1]] . ' ' . $parts[0];
    $dataBulan[] = (float)$g['total'];
}

// service terbaru (dengan ringkasan perangkat)
$serviceTerbaru = $pdo->query("
    SELECT s.*, c.nama as nama_customer,
        GROUP_CONCAT(DISTINCT sd.jenis_perangkat ORDER BY sd.urutan SEPARATOR ', ') as daftar_perangkat,
        COUNT(DISTINCT sd.id) as jumlah_perangkat,
        GROUP_CONCAT(DISTINCT sd.status) as daftar_status
    FROM services s
    JOIN customers c ON c.id = s.customer_id
    LEFT JOIN service_devices sd ON sd.service_id = s.id
    GROUP BY s.id
    ORDER BY s.id DESC LIMIT 6
")->fetchAll();

$statusColor = status_perangkat_color();
$statusLabel = status_perangkat_label();

$page_title = 'Dashboard'; $active = 'dashboard';
require_once __DIR__ . '/includes/header.php';
?>

<div class="row g-3 mb-3">
    <div class="col-6 col-lg-3">
        <div class="stat-card bg-blue">
            <i class="fa-solid fa-toolbox"></i>
            <h3><?= $totalService ?></h3>
            <small>Total Transaksi Service</small>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="stat-card bg-orange">
            <i class="fa-solid fa-hourglass-half"></i>
            <h3><?= $serviceProses ?></h3>
            <small>Sedang Diproses</small>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="stat-card bg-green">
            <i class="fa-solid fa-sack-dollar"></i>
            <h3 style="font-size:1.3rem;"><?= rupiah($pendapatanBulanIni) ?></h3>
            <small>Pendapatan Bulan Ini</small>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="stat-card bg-red">
            <i class="fa-solid fa-triangle-exclamation"></i>
            <h3 style="font-size:1.3rem;"><?= rupiah($piutang) ?></h3>
            <small>Piutang Belum Lunas</small>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-8">
        <div class="card p-3">
            <h6 class="mb-3">Grafik Pendapatan (6 Bulan Terakhir)</h6>
            <canvas id="chartPendapatan" height="110"></canvas>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card p-3 h-100">
            <h6 class="mb-3">Ringkasan</h6>
            <div class="d-flex justify-content-between border-bottom py-2">
                <span class="text-muted">Service Selesai</span>
                <b><?= $serviceSelesai ?></b>
            </div>
            <div class="d-flex justify-content-between border-bottom py-2">
                <span class="text-muted">Stok Menipis</span>
                <b class="<?= $stokMenipis > 0 ? 'text-danger' : '' ?>"><?= $stokMenipis ?> item</b>
            </div>
            <div class="d-flex justify-content-between py-2">
                <a href="<?= BASE_URL ?>/sparepart/index.php?filter=menipis" class="btn btn-sm btn-outline-danger w-100 mt-2">
                    <i class="fa-solid fa-box-open"></i> Cek Stok Menipis
                </a>
            </div>
            <a href="<?= BASE_URL ?>/service/form.php" class="btn btn-primary w-100 mt-2">
                <i class="fa-solid fa-plus"></i> Transaksi Service Baru
            </a>
            <a href="<?= BASE_URL ?>/riwayat/index.php" class="btn btn-outline-secondary w-100 mt-2">
                <i class="fa-solid fa-clock-rotate-left"></i> Cari Riwayat Service
            </a>
        </div>
    </div>
</div>

<div class="card p-3 mt-3">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h6 class="mb-0">Transaksi Service Terbaru</h6>
        <a href="<?= BASE_URL ?>/service/index.php" class="btn btn-sm btn-outline-primary">Lihat Semua</a>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr>
                <th>Invoice</th><th>Pelanggan</th><th>Perangkat</th><th>Status</th><th>Total</th><th>Tanggal</th>
            </tr></thead>
            <tbody>
            <?php foreach ($serviceTerbaru as $s): ?>
                <?php
                    $daftarStatus = $s['daftar_status'] ? explode(',', $s['daftar_status']) : [];
                    $statusRingkas = ringkas_status_invoice($daftarStatus);
                ?>
                <tr onclick="window.location='<?= BASE_URL ?>/service/detail.php?id=<?= $s['id'] ?>'" style="cursor:pointer">
                    <td class="fw-semibold"><?= htmlspecialchars($s['invoice_no']) ?></td>
                    <td><?= htmlspecialchars($s['nama_customer']) ?></td>
                    <td><?= htmlspecialchars($s['daftar_perangkat'] ?: '-') ?><?= $s['jumlah_perangkat'] > 1 ? ' <span class="badge bg-secondary badge-status">'.$s['jumlah_perangkat'].' barang</span>' : '' ?></td>
                    <td><span class="badge bg-<?= $statusColor[$statusRingkas] ?> badge-status"><?= $statusLabel[$statusRingkas] ?></span></td>
                    <td><?= rupiah($s['total_biaya']) ?></td>
                    <td><?= tgl_indo($s['tanggal_masuk']) ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (empty($serviceTerbaru)): ?>
                <tr><td colspan="6" class="text-center text-muted py-3">Belum ada transaksi</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script>
new Chart(document.getElementById('chartPendapatan'), {
    type: 'bar',
    data: {
        labels: <?= json_encode($labelBulan) ?>,
        datasets: [{
            label: 'Pendapatan',
            data: <?= json_encode($dataBulan) ?>,
            backgroundColor: '#2563eb',
            borderRadius: 6
        }]
    },
    options: {
        responsive: true,
        plugins: { legend: { display: false } },
        scales: { y: { ticks: { callback: v => formatRupiah(v) } } }
    }
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
