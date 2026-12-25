<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../auth.php';

$id = $_GET['id'] ?? null;
if ($id) {
    try {
        $pdo->prepare("DELETE FROM customers WHERE id=?")->execute([$id]);
        set_flash('success', 'Pelanggan berhasil dihapus.');
    } catch (PDOException $e) {
        set_flash('danger', 'Pelanggan tidak dapat dihapus karena masih punya riwayat transaksi service. Hapus dulu semua transaksi service pelanggan ini kalau memang ingin menghapusnya.');
    }
}
redirect('/customer/index.php');
