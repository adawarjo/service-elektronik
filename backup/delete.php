<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../auth.php';

if (!is_admin()) {
    set_flash('danger', 'Hanya admin yang dapat menghapus backup database.');
    redirect('/index.php');
}

$file = $_GET['file'] ?? '';
$file = basename($file); // cegah path traversal

if (!preg_match('/^backup_[A-Za-z0-9_]+_\d{8}_\d{6}\.sql$/', $file)) {
    set_flash('danger', 'Nama file backup tidak valid.');
    redirect('/backup/index.php');
}

$filepath = BACKUP_DIR . $file;
if (file_exists($filepath) && unlink($filepath)) {
    set_flash('success', 'File backup berhasil dihapus dari server.');
} else {
    set_flash('danger', 'File backup tidak ditemukan atau gagal dihapus.');
}

redirect('/backup/index.php');
