<?php
require_once __DIR__ . '/config.php';

$settings = get_settings($pdo);
$namaApp = $settings['nama_usaha'] ?: APP_NAME;

header('Content-Type: application/manifest+json');

echo json_encode([
    'id' => BASE_URL . '/',
    'name' => $namaApp,
    'short_name' => 'ServiceKu',
    'description' => 'Sistem pencatatan service elektronik, stok sparepart, dan laporan keuangan.',
    'start_url' => BASE_URL . '/index.php',
    'scope' => BASE_URL . '/',
    'display' => 'standalone',
    'orientation' => 'portrait-primary',
    'background_color' => '#f4f6fb',
    'theme_color' => '#2563eb',
    'icons' => [
        [
            'src' => BASE_URL . '/assets/icons/icon-192.png',
            'sizes' => '192x192',
            'type' => 'image/png',
            'purpose' => 'any',
        ],
        [
            'src' => BASE_URL . '/assets/icons/icon-512.png',
            'sizes' => '512x512',
            'type' => 'image/png',
            'purpose' => 'any',
        ],
        [
            'src' => BASE_URL . '/assets/icons/icon-192.png',
            'sizes' => '192x192',
            'type' => 'image/png',
            'purpose' => 'maskable',
        ],
        [
            'src' => BASE_URL . '/assets/icons/icon-512.png',
            'sizes' => '512x512',
            'type' => 'image/png',
            'purpose' => 'maskable',
        ],
    ],
], JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
