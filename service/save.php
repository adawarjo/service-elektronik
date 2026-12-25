<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('/service/index.php');

/**
 * Bersihkan string angka dari format tampilan (pemisah ribuan berupa titik, mis. "650.000")
 * menjadi angka murni untuk disimpan ke database. Aplikasi ini tidak memakai desimal pada
 * nilai uang, jadi SEMUA karakter non-digit (termasuk titik) dibuang.
 */
function clean_number($v) {
    $digits = preg_replace('/[^0-9]/', '', (string)$v);
    return $digits === '' ? 0.0 : (float) $digits;
}

$id = $_POST['id'] ?: null;
$invoice_no = trim($_POST['invoice_no']);
$customer_id = (int)$_POST['customer_id'];
$tanggal_masuk = $_POST['tanggal_masuk'];
$tanggal_selesai = $_POST['tanggal_selesai'] ?: null;
$diskon_persen = clean_number($_POST['diskon_persen']);
$diskon_nominal = clean_number($_POST['diskon_nominal']);
$status_bayar = $_POST['status_bayar'];
$jumlah_bayar = clean_number($_POST['jumlah_bayar']);
$catatan = trim($_POST['catatan']);

$devices = json_decode($_POST['devices_json'] ?? '[]', true);

if (!$customer_id) {
    set_flash('danger', 'Pelanggan wajib dipilih.');
    redirect($id ? "/service/form.php?id=$id" : '/service/form.php');
}
if (!is_array($devices) || count($devices) === 0) {
    set_flash('danger', 'Minimal harus ada 1 perangkat yang diservis.');
    redirect($id ? "/service/form.php?id=$id" : '/service/form.php');
}

$validStatus = array_keys(status_perangkat_label());

// validasi & rapikan tiap device sebelum diproses
$cleanDevices = [];
foreach ($devices as $dev) {
    $jenis = trim($dev['jenis_perangkat'] ?? '');
    $kerusakan = trim($dev['kerusakan'] ?? '');
    if ($jenis === '' || $kerusakan === '') {
        set_flash('danger', 'Jenis perangkat dan keluhan/kerusakan wajib diisi untuk setiap perangkat.');
        redirect($id ? "/service/form.php?id=$id" : '/service/form.php');
    }
    $status = in_array($dev['status'] ?? '', $validStatus) ? $dev['status'] : 'diterima';

    $items = [];
    foreach (($dev['items'] ?? []) as $it) {
        $spId = (int)($it['sparepart_id'] ?? 0);
        if (!$spId) continue;
        $qty = max(1, (int)($it['qty'] ?? 1));
        $harga = clean_number($it['harga'] ?? 0);
        $items[] = ['sparepart_id' => $spId, 'qty' => $qty, 'harga' => $harga, 'subtotal' => $qty * $harga];
    }

    $cleanDevices[] = [
        'jenis_perangkat' => $jenis,
        'merk' => trim($dev['merk'] ?? ''),
        'nomor_seri' => trim($dev['nomor_seri'] ?? ''),
        'kerusakan' => $kerusakan,
        'teknisi' => trim($dev['teknisi'] ?? ''),
        'status' => $status,
        'biaya_jasa' => clean_number($dev['biaya_jasa'] ?? 0),
        'garansi_hari' => max(0, (int)($dev['garansi_hari'] ?? 0)),
        'tanggal_selesai' => !empty($dev['tanggal_selesai']) ? $dev['tanggal_selesai'] : null,
        'catatan' => trim($dev['catatan'] ?? ''),
        'items' => $items,
    ];
}

$totalJasa = array_sum(array_column($cleanDevices, 'biaya_jasa'));
$totalSparepart = 0;
foreach ($cleanDevices as $dev) {
    $totalSparepart += array_sum(array_column($dev['items'], 'subtotal'));
}
$totalBiaya = max(0, $totalJasa + $totalSparepart - $diskon_nominal);

$pdo->beginTransaction();
try {
    if ($id) {
        // kembalikan stok lama sebelum apply yang baru
        $oldDevices = $pdo->prepare("SELECT id FROM service_devices WHERE service_id=?");
        $oldDevices->execute([$id]);
        foreach ($oldDevices->fetchAll() as $od) {
            $oldItems = $pdo->prepare("SELECT * FROM service_items WHERE service_device_id=?");
            $oldItems->execute([$od['id']]);
            foreach ($oldItems->fetchAll() as $oi) {
                $pdo->prepare("UPDATE spareparts SET stok = stok + ? WHERE id=?")->execute([$oi['qty'], $oi['sparepart_id']]);
                $pdo->prepare("INSERT INTO stock_movements (sparepart_id, jenis, qty, keterangan, referensi) VALUES (?,?,?,?,?)")
                    ->execute([$oi['sparepart_id'], 'masuk', $oi['qty'], 'Pengembalian stok (edit transaksi)', $invoice_no]);
            }
        }
        // hapus semua device lama (cascade otomatis menghapus service_items terkait)
        $pdo->prepare("DELETE FROM service_devices WHERE service_id=?")->execute([$id]);

        $stmt = $pdo->prepare("UPDATE services SET customer_id=?, tanggal_masuk=?, tanggal_selesai=?, total_jasa=?, total_sparepart=?, diskon_persen=?, diskon_nominal=?, total_biaya=?, status_bayar=?, jumlah_bayar=?, catatan=? WHERE id=?");
        $stmt->execute([$customer_id, $tanggal_masuk, $tanggal_selesai, $totalJasa, $totalSparepart, $diskon_persen, $diskon_nominal, $totalBiaya, $status_bayar, $jumlah_bayar, $catatan, $id]);
        $serviceId = $id;
        $msg = 'Transaksi service berhasil diperbarui.';
    } else {
        $verify_token = generate_verify_token();
        $stmt = $pdo->prepare("INSERT INTO services (invoice_no, customer_id, tanggal_masuk, tanggal_selesai, total_jasa, total_sparepart, diskon_persen, diskon_nominal, total_biaya, status_bayar, jumlah_bayar, catatan, verify_token) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)");
        $stmt->execute([$invoice_no, $customer_id, $tanggal_masuk, $tanggal_selesai, $totalJasa, $totalSparepart, $diskon_persen, $diskon_nominal, $totalBiaya, $status_bayar, $jumlah_bayar, $catatan, $verify_token]);
        $serviceId = $pdo->lastInsertId();
        $msg = 'Transaksi service baru berhasil disimpan.';
    }

    // jaring pengaman: pastikan invoice ini selalu punya verify_token (utk QR code TTE),
    // termasuk invoice lama yang mungkin belum sempat ter-generate token-nya
    $tokenCheck = $pdo->prepare("SELECT verify_token FROM services WHERE id=?");
    $tokenCheck->execute([$serviceId]);
    if (empty($tokenCheck->fetch()['verify_token'])) {
        $pdo->prepare("UPDATE services SET verify_token=? WHERE id=?")->execute([generate_verify_token(), $serviceId]);
    }

    // simpan tiap perangkat + sparepart-nya, kurangi stok
    foreach ($cleanDevices as $urutan => $dev) {
        $devStmt = $pdo->prepare("INSERT INTO service_devices (service_id, jenis_perangkat, merk, nomor_seri, kerusakan, teknisi, status, biaya_jasa, garansi_hari, tanggal_selesai, catatan, urutan) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)");
        $devStmt->execute([$serviceId, $dev['jenis_perangkat'], $dev['merk'], $dev['nomor_seri'], $dev['kerusakan'], $dev['teknisi'], $dev['status'], $dev['biaya_jasa'], $dev['garansi_hari'], $dev['tanggal_selesai'], $dev['catatan'], $urutan]);
        $deviceId = $pdo->lastInsertId();

        foreach ($dev['items'] as $it) {
            $spStmt = $pdo->prepare("SELECT stok, nama FROM spareparts WHERE id=? FOR UPDATE");
            $spStmt->execute([$it['sparepart_id']]);
            $sp = $spStmt->fetch();
            if (!$sp) continue;
            if ($sp['stok'] < $it['qty']) {
                throw new Exception("Stok sparepart '{$sp['nama']}' tidak mencukupi untuk perangkat '{$dev['jenis_perangkat']}' (sisa {$sp['stok']}).");
            }
            $pdo->prepare("INSERT INTO service_items (service_device_id, sparepart_id, qty, harga_satuan, subtotal) VALUES (?,?,?,?,?)")
                ->execute([$deviceId, $it['sparepart_id'], $it['qty'], $it['harga'], $it['subtotal']]);
            $pdo->prepare("UPDATE spareparts SET stok = stok - ? WHERE id=?")->execute([$it['qty'], $it['sparepart_id']]);
            $pdo->prepare("INSERT INTO stock_movements (sparepart_id, jenis, qty, keterangan, referensi) VALUES (?,?,?,?,?)")
                ->execute([$it['sparepart_id'], 'keluar', $it['qty'], 'Dipakai untuk service (' . $dev['jenis_perangkat'] . ')', $invoice_no]);
        }
    }

    // catat pembayaran jika ada nominal baru
    if ($jumlah_bayar > 0) {
        $existingPay = $pdo->prepare("SELECT COALESCE(SUM(jumlah),0) t FROM payments WHERE service_id=?");
        $existingPay->execute([$serviceId]);
        $sudahTercatat = (float)$existingPay->fetch()['t'];
        $selisih = $jumlah_bayar - $sudahTercatat;
        if ($selisih > 0) {
            $pdo->prepare("INSERT INTO payments (service_id, jumlah, metode, keterangan) VALUES (?,?,?,?)")
                ->execute([$serviceId, $selisih, 'tunai', 'Pembayaran service']);
        }
    }

    $pdo->commit();
    set_flash('success', $msg);
    redirect('/service/detail.php?id=' . $serviceId);
} catch (Exception $e) {
    $pdo->rollBack();
    set_flash('danger', 'Gagal menyimpan: ' . $e->getMessage());
    redirect($id ? "/service/form.php?id=$id" : '/service/form.php');
}
