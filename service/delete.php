<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../auth.php';

$id = $_GET['id'] ?? null;
if ($id) {
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare("SELECT invoice_no FROM services WHERE id=?");
        $stmt->execute([$id]);
        $inv = $stmt->fetch();

        $devices = $pdo->prepare("SELECT id FROM service_devices WHERE service_id=?");
        $devices->execute([$id]);
        foreach ($devices->fetchAll() as $dev) {
            $items = $pdo->prepare("SELECT * FROM service_items WHERE service_device_id=?");
            $items->execute([$dev['id']]);
            foreach ($items->fetchAll() as $it) {
                $pdo->prepare("UPDATE spareparts SET stok = stok + ? WHERE id=?")->execute([$it['qty'], $it['sparepart_id']]);
                $pdo->prepare("INSERT INTO stock_movements (sparepart_id, jenis, qty, keterangan, referensi) VALUES (?,?,?,?,?)")
                    ->execute([$it['sparepart_id'], 'masuk', $it['qty'], 'Pengembalian stok (hapus transaksi)', $inv['invoice_no'] ?? '']);
            }
        }

        // hapus services akan cascade menghapus service_devices, yang cascade menghapus service_items
        $pdo->prepare("DELETE FROM services WHERE id=?")->execute([$id]);
        $pdo->commit();
        set_flash('success', 'Transaksi berhasil dihapus, stok sparepart telah dikembalikan.');
    } catch (Exception $e) {
        $pdo->rollBack();
        set_flash('danger', 'Gagal menghapus transaksi: ' . $e->getMessage());
    }
}
redirect('/service/index.php');
