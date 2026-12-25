<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../auth.php';

$id = $_GET['id'] ?? null;
if ($id) {
    try {
        $pdo->prepare("DELETE FROM spareparts WHERE id=?")->execute([$id]);
        set_flash('success', 'Sparepart berhasil dihapus.');
    } catch (PDOException $e) {
        set_flash('danger', 'Sparepart tidak dapat dihapus karena masih terpakai di data transaksi service.');
    }
}
redirect('/sparepart/index.php');
