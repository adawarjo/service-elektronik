<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../auth.php';

if (!is_admin()) {
    set_flash('danger', 'Hanya admin yang dapat melakukan restore database.');
    redirect('/index.php');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_FILES['sql_file'])) {
    redirect('/backup/index.php');
}

$file = $_FILES['sql_file'];

if ($file['error'] !== UPLOAD_ERR_OK) {
    $pesanError = [
        UPLOAD_ERR_INI_SIZE => 'File melebihi batas ukuran upload server (upload_max_filesize di php.ini).',
        UPLOAD_ERR_FORM_SIZE => 'File melebihi batas ukuran upload form.',
        UPLOAD_ERR_PARTIAL => 'File hanya terupload sebagian, coba lagi.',
        UPLOAD_ERR_NO_FILE => 'Tidak ada file yang dipilih.',
    ];
    set_flash('danger', $pesanError[$file['error']] ?? 'Gagal mengunggah file.');
    redirect('/backup/index.php');
}

$ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
if ($ext !== 'sql') {
    set_flash('danger', 'File harus berformat .sql');
    redirect('/backup/index.php');
}

$sqlContent = file_get_contents($file['tmp_name']);
if ($sqlContent === false || trim($sqlContent) === '') {
    set_flash('danger', 'File kosong atau tidak dapat dibaca.');
    redirect('/backup/index.php');
}

$statements = split_sql_statements($sqlContent);
if (empty($statements)) {
    set_flash('danger', 'Tidak ditemukan statement SQL yang valid dalam file ini.');
    redirect('/backup/index.php');
}

$berhasil = 0;
$gagal = 0;
$errorPertama = null;

// DDL (CREATE/DROP TABLE) di MySQL otomatis commit sendiri (tidak bisa di-rollback
// lewat transaksi), jadi proses ini TIDAK sepenuhnya atomik. Itu sebabnya restore
// selalu mewajibkan backup terbaru dulu sebelum dijalankan.
foreach ($statements as $stmt) {
    if (trim($stmt) === '') continue;
    try {
        $pdo->exec($stmt);
        $berhasil++;
    } catch (PDOException $e) {
        $gagal++;
        if ($errorPertama === null) $errorPertama = $e->getMessage();
    }
}

if ($gagal === 0) {
    set_flash('success', "Restore berhasil! $berhasil statement SQL dijalankan tanpa error.");
} else {
    set_flash('danger', "Restore selesai dengan $gagal error dari total " . ($berhasil + $gagal) . " statement (berhasil: $berhasil). Error pertama: " . $errorPertama . ". Database mungkin dalam kondisi tidak lengkap — sebaiknya restore ulang dari backup yang valid.");
}

redirect('/backup/index.php');
