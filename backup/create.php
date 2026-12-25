<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../auth.php';

if (!is_admin()) {
    set_flash('danger', 'Hanya admin yang dapat membuat backup database.');
    redirect('/index.php');
}

if (!is_dir(BACKUP_DIR)) {
    @mkdir(BACKUP_DIR, 0755, true);
}

try {
    $sql = generate_backup_sql($pdo, DB_NAME);

    // nama file berdasarkan tanggal & jam backup dibuat, mis: backup_service_elektronik_20260819_143205.sql
    $filename = 'backup_' . DB_NAME . '_' . date('Ymd_His') . '.sql';
    $filepath = BACKUP_DIR . $filename;

    if (file_put_contents($filepath, $sql) === false) {
        throw new Exception('Gagal menulis file backup ke server. Cek permission folder "backups/" (harus writable).');
    }

    set_flash('success', 'Backup berhasil dibuat: ' . $filename);
} catch (Exception $e) {
    set_flash('danger', 'Gagal membuat backup: ' . $e->getMessage());
}

redirect('/backup/index.php');
