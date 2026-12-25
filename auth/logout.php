<?php
require_once __DIR__ . '/../config.php';

if (isset($_SESSION['user_id'])) {
    clear_remember_token($pdo, $_SESSION['user_id']);
} else {
    clear_remember_token($pdo); // pastikan cookie tetap dihapus di browser meski session sudah kosong
}

session_destroy();
redirect('/auth/login.php');
