<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../auth.php';

if (!is_admin()) {
    set_flash('danger', 'Hanya admin yang dapat mengunduh backup database.');
    redirect('/index.php');
}

$file = $_GET['file'] ?? '';
$file = basename($file); // cegah path traversal (../../dst)

// validasi ketat: hanya izinkan nama file sesuai pola backup yang kita generate sendiri
if (!preg_match('/^backup_[A-Za-z0-9_]+_\d{8}_\d{6}\.sql$/', $file)) {
    set_flash('danger', 'Nama file backup tidak valid.');
    redirect('/backup/index.php');
}

$filepath = BACKUP_DIR . $file;
if (!file_exists($filepath)) {
    set_flash('danger', 'File backup tidak ditemukan.');
    redirect('/backup/index.php');
}

header('Content-Type: application/sql');
header('Content-Disposition: attachment; filename="' . $file . '"');
header('Content-Length: ' . filesize($filepath));
header('Cache-Control: no-cache, no-store, must-revalidate');
readfile($filepath);
exit;
