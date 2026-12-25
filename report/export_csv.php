<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../auth.php';

$dari = $_GET['dari'] ?? date('Y-m-01');
$sampai = $_GET['sampai'] ?? date('Y-m-t');

$stmt = $pdo->prepare("
    SELECT s.invoice_no, s.tanggal_masuk, c.nama as pelanggan, s.total_jasa, s.total_sparepart, s.diskon_nominal, s.total_biaya, s.jumlah_bayar, s.status_bayar,
           (SELECT GROUP_CONCAT(sd.jenis_perangkat SEPARATOR ', ') FROM service_devices sd WHERE sd.service_id = s.id) as daftar_perangkat
    FROM services s JOIN customers c ON c.id=s.customer_id
    WHERE s.tanggal_masuk BETWEEN ? AND ?
    ORDER BY s.tanggal_masuk ASC
");
$stmt->execute([$dari, $sampai]);
$rows = $stmt->fetchAll();

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="laporan-keuangan-' . $dari . '_sd_' . $sampai . '.csv"');

$out = fopen('php://output', 'w');
fputs($out, "\xEF\xBB\xBF"); // BOM agar Excel baca UTF-8 dgn benar
fputcsv($out, ['Invoice', 'Tanggal', 'Pelanggan', 'Perangkat', 'Biaya Jasa', 'Total Sparepart', 'Diskon', 'Total Biaya', 'Sudah Dibayar', 'Status Bayar']);
foreach ($rows as $r) {
    fputcsv($out, [
        $r['invoice_no'], $r['tanggal_masuk'], $r['pelanggan'], $r['daftar_perangkat'],
        $r['total_jasa'], $r['total_sparepart'], $r['diskon_nominal'], $r['total_biaya'], $r['jumlah_bayar'], $r['status_bayar']
    ]);
}
fclose($out);
exit;
