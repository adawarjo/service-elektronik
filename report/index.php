<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../auth.php';

$dari = $_GET['dari'] ?? date('Y-m-01');
$sampai = $_GET['sampai'] ?? date('Y-m-t');

// ===== PENDAPATAN (dari service) =====
$stmt = $pdo->prepare("
    SELECT s.*, c.nama as nama_customer FROM services s
    JOIN customers c ON c.id = s.customer_id
    WHERE s.tanggal_masuk BETWEEN ? AND ?
    ORDER BY s.tanggal_masuk ASC
");
$stmt->execute([$dari, $sampai]);
$serviceList = $stmt->fetchAll();

$totalJasa = array_sum(array_column($serviceList, 'total_jasa'));
$totalSparepartJual = array_sum(array_column($serviceList, 'total_sparepart'));
$totalDiskon = array_sum(array_column($serviceList, 'diskon_nominal'));
$totalPendapatan = array_sum(array_column($serviceList, 'total_biaya'));
$totalPiutang = array_sum(array_map(fn($s) => max(0, $s['total_biaya'] - $s['jumlah_bayar']), $serviceList));

// ===== HPP SPAREPART (modal dari sparepart yang terjual dalam rentang tsb) =====
$hppStmt = $pdo->prepare("
    SELECT COALESCE(SUM(si.qty * sp.harga_beli),0) as hpp
    FROM service_items si
    JOIN spareparts sp ON sp.id = si.sparepart_id
    JOIN service_devices sd ON sd.id = si.service_device_id
    JOIN services s ON s.id = sd.service_id
    WHERE s.tanggal_masuk BETWEEN ? AND ? AND sd.status != 'batal'
");
$hppStmt->execute([$dari, $sampai]);
$totalHPP = (float)$hppStmt->fetch()['hpp'];

// ===== PENGELUARAN OPERASIONAL =====
$expStmt = $pdo->prepare("SELECT * FROM expenses WHERE tanggal BETWEEN ? AND ? ORDER BY tanggal ASC");
$expStmt->execute([$dari, $sampai]);
$expenseList = $expStmt->fetchAll();
$totalExpense = array_sum(array_column($expenseList, 'jumlah'));

// ===== LABA RUGI =====
$labaKotor = $totalPendapatan - $totalHPP;
$labaBersih = $labaKotor - $totalExpense;

// grafik harian
$grafikStmt = $pdo->prepare("
    SELECT tanggal_masuk as tgl, SUM(total_biaya) total
    FROM services WHERE tanggal_masuk BETWEEN ? AND ?
    GROUP BY tanggal_masuk ORDER BY tanggal_masuk
");
$grafikStmt->execute([$dari, $sampai]);
$grafikData = $grafikStmt->fetchAll();
$labelGrafik = array_map(fn($g) => date('d/m', strtotime($g['tgl'])), $grafikData);
$dataGrafik = array_map(fn($g) => (float)$g['total'], $grafikData);

// pengeluaran per kategori (untuk pie chart)
$kategoriExpense = [];
foreach ($expenseList as $e) {
    $kategoriExpense[$e['kategori']] = ($kategoriExpense[$e['kategori']] ?? 0) + (float)$e['jumlah'];
}

$page_title = 'Laporan Keuangan'; $active = 'report';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="card p-3 mb-3 no-print">
    <form class="row g-2 align-items-end" method="GET">
        <div class="col-6 col-md-3">
            <label class="form-label mb-1">Dari Tanggal</label>
            <input type="date" name="dari" class="form-control" value="<?= htmlspecialchars($dari) ?>">
        </div>
        <div class="col-6 col-md-3">
            <label class="form-label mb-1">Sampai Tanggal</label>
            <input type="date" name="sampai" class="form-control" value="<?= htmlspecialchars($sampai) ?>">
        </div>
        <div class="col-6 col-md-2">
            <button class="btn btn-primary w-100"><i class="fa-solid fa-filter"></i> Terapkan</button>
        </div>
        <div class="col-6 col-md-2">
            <button type="button" onclick="window.print()" class="btn btn-outline-secondary w-100"><i class="fa-solid fa-print"></i> Cetak</button>
        </div>
        <div class="col-12 col-md-2">
            <a href="<?= BASE_URL ?>/report/export_csv.php?dari=<?= $dari ?>&sampai=<?= $sampai ?>" class="btn btn-outline-success w-100"><i class="fa-solid fa-file-csv"></i> Export CSV</a>
        </div>
    </form>
</div>

<div class="text-center mb-3 d-none d-print-block">
    <h5>Laporan Keuangan</h5>
    <small>Periode: <?= tgl_indo($dari) ?> s/d <?= tgl_indo($sampai) ?></small>
</div>

<div class="row g-3 mb-3">
    <div class="col-6 col-lg-3">
        <div class="stat-card bg-blue">
            <i class="fa-solid fa-sack-dollar"></i>
            <h3 style="font-size:1.25rem;"><?= rupiah($totalPendapatan) ?></h3>
            <small>Total Pendapatan</small>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="stat-card bg-orange">
            <i class="fa-solid fa-boxes-stacked"></i>
            <h3 style="font-size:1.25rem;"><?= rupiah($totalHPP) ?></h3>
            <small>HPP Sparepart (Modal)</small>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="stat-card bg-red">
            <i class="fa-solid fa-money-bill-wave"></i>
            <h3 style="font-size:1.25rem;"><?= rupiah($totalExpense) ?></h3>
            <small>Pengeluaran Operasional</small>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="stat-card <?= $labaBersih >= 0 ? 'bg-green' : 'bg-red' ?>">
            <i class="fa-solid fa-chart-line"></i>
            <h3 style="font-size:1.25rem;"><?= rupiah($labaBersih) ?></h3>
            <small>Laba Bersih</small>
        </div>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-lg-8">
        <div class="card p-3">
            <h6 class="mb-3">Grafik Pendapatan Harian</h6>
            <canvas id="chartHarian" height="100"></canvas>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card p-3">
            <h6 class="mb-3">Laba Rugi Ringkas</h6>
            <div class="d-flex justify-content-between py-1"><span>Pendapatan Jasa</span><span><?= rupiah($totalJasa) ?></span></div>
            <div class="d-flex justify-content-between py-1"><span>Pendapatan Sparepart</span><span><?= rupiah($totalSparepartJual) ?></span></div>
            <div class="d-flex justify-content-between py-1 text-danger"><span>Diskon Diberikan</span><span>- <?= rupiah($totalDiskon) ?></span></div>
            <div class="d-flex justify-content-between py-1 fw-semibold border-top pt-2"><span>Total Pendapatan</span><span><?= rupiah($totalPendapatan) ?></span></div>
            <div class="d-flex justify-content-between py-1 text-danger"><span>HPP Sparepart</span><span>- <?= rupiah($totalHPP) ?></span></div>
            <div class="d-flex justify-content-between py-1 fw-semibold"><span>Laba Kotor</span><span><?= rupiah($labaKotor) ?></span></div>
            <div class="d-flex justify-content-between py-1 text-danger"><span>Pengeluaran Operasional</span><span>- <?= rupiah($totalExpense) ?></span></div>
            <div class="d-flex justify-content-between fw-bold fs-5 border-top pt-2 <?= $labaBersih >= 0 ? 'text-success' : 'text-danger' ?>">
                <span>LABA BERSIH</span><span><?= rupiah($labaBersih) ?></span>
            </div>
            <hr class="no-print">
            <div class="d-flex justify-content-between py-1 text-warning no-print">
                <span>Piutang Belum Terbayar</span><span><?= rupiah($totalPiutang) ?></span>
            </div>
        </div>
    </div>
</div>

<div class="card p-3">
    <h6 class="mb-3">Detail Transaksi Periode Ini (<?= count($serviceList) ?> transaksi)</h6>
    <div class="table-responsive">
        <table class="table table-sm table-hover mb-0">
            <thead><tr><th>Invoice</th><th>Tanggal</th><th>Pelanggan</th><th class="text-end">Jasa</th><th class="text-end">Sparepart</th><th class="text-end">Diskon</th><th class="text-end">Total</th><th>Status Bayar</th></tr></thead>
            <tbody>
            <?php foreach ($serviceList as $s): ?>
                <tr>
                    <td><?= htmlspecialchars($s['invoice_no']) ?></td>
                    <td><?= tgl_indo($s['tanggal_masuk']) ?></td>
                    <td><?= htmlspecialchars($s['nama_customer']) ?></td>
                    <td class="text-end"><?= rupiah($s['total_jasa']) ?></td>
                    <td class="text-end"><?= rupiah($s['total_sparepart']) ?></td>
                    <td class="text-end"><?= rupiah($s['diskon_nominal']) ?></td>
                    <td class="text-end fw-semibold"><?= rupiah($s['total_biaya']) ?></td>
                    <td><?= $s['status_bayar'] === 'lunas' ? '<span class="badge bg-success">Lunas</span>' : ($s['status_bayar']==='dp' ? '<span class="badge bg-warning">DP</span>' : '<span class="badge bg-danger">Belum Lunas</span>') ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (empty($serviceList)): ?>
                <tr><td colspan="8" class="text-center text-muted py-3">Tidak ada transaksi pada periode ini</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script>
new Chart(document.getElementById('chartHarian'), {
    type: 'line',
    data: {
        labels: <?= json_encode($labelGrafik) ?>,
        datasets: [{
            label: 'Pendapatan',
            data: <?= json_encode($dataGrafik) ?>,
            borderColor: '#2563eb',
            backgroundColor: 'rgba(37,99,235,.1)',
            fill: true, tension: .3
        }]
    },
    options: {
        responsive: true,
        plugins: { legend: { display: false } },
        scales: { y: { ticks: { callback: v => formatRupiah(v) } } }
    }
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
