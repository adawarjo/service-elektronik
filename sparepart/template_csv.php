<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../auth.php';

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="template_import_sparepart.csv"');

$out = fopen('php://output', 'w');
fputs($out, "\xEF\xBB\xBF"); // BOM agar Excel baca UTF-8 dgn benar
fputcsv($out, ['kode', 'nama', 'kategori', 'satuan', 'stok', 'stok_minimum', 'harga_beli', 'harga_jual']);
fputcsv($out, ['SP-100', 'LCD TV 43 inch', 'TV', 'pcs', 10, 2, 500000, 750000]);
fputcsv($out, ['SP-101', 'Baterai HP Xiaomi', 'HP', 'pcs', 20, 5, 60000, 120000]);
fputcsv($out, ['SP-102', 'Timer Mesin Cuci', 'Mesin Cuci', 'pcs', 8, 2, 45000, 90000]);
fclose($out);
exit;
