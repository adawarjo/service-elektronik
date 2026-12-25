<?php
/**
 * Wajib di-include SETELAH config.php pada setiap halaman yang butuh login.
 */
if (!isset($_SESSION['user_id'])) {
    // session sudah habis - coba login otomatis lewat cookie "Ingat Saya" dulu
    // sebelum benar-benar melempar ke halaman login.
    if (!try_remember_login($pdo)) {
        redirect('/auth/login.php');
    }
}

function current_user() {
    return [
        'id' => $_SESSION['user_id'] ?? null,
        'nama' => $_SESSION['user_nama'] ?? '',
        'role' => $_SESSION['user_role'] ?? '',
        'username' => $_SESSION['username'] ?? '',
    ];
}

function is_admin() {
    return ($_SESSION['user_role'] ?? '') === 'admin';
}
