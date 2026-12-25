<?php
/**
 * KONFIGURASI DATABASE
 * Sesuaikan dengan environment server Anda (XAMPP/Laragon/Hosting)
 */
define('DB_HOST', 'localhost');
define('DB_NAME', 'service_elektronik');
define('DB_USER', 'root');
define('DB_PASS', '');

define('APP_NAME', 'ServiceKu - Sistem Service Elektronik');
define('BASE_URL', '/service-elektronik'); // sesuaikan dengan folder di server, tanpa trailing slash
define('BACKUP_DIR', __DIR__ . '/backups/');

require_once __DIR__ . '/version.php'; // define('APP_VERSION', ...) - lihat file tsb & CHANGELOG.md

date_default_timezone_set('Asia/Jakarta');

try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
} catch (PDOException $e) {
    die("Koneksi database gagal: " . $e->getMessage());
}

// Pisahkan sesi PHP dari aplikasi lain pada host yang sama.
define('SESSION_COOKIE_NAME', 'serviceku_session');
function app_cookie_path() {
    return BASE_URL !== '' ? BASE_URL . '/' : '/';
}
$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['SERVER_PORT'] ?? '') == 443;
session_name(SESSION_COOKIE_NAME);
session_set_cookie_params([
    'path' => app_cookie_path(),
    'secure' => $isHttps,
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();

define('REMEMBER_COOKIE_NAME', 'serviceku_remember');
define('REMEMBER_DURATION', 86400); // 1 hari, dalam detik

/** Path cookie disesuaikan dengan BASE_URL supaya tidak bentrok dgn aplikasi lain di domain yg sama */
function remember_cookie_path() {
    return app_cookie_path();
}

/**
 * Buat & simpan token "Ingat Saya" baru untuk user ini, lalu set cookie di browser.
 * Hanya HASH token yang disimpan di database (bukan token asli), mirip prinsip
 * penyimpanan password - supaya kalaupun database bocor, token asli tetap aman.
 */
function create_remember_token($pdo, $userId) {
    $tokenAsli = bin2hex(random_bytes(32));
    $hashToken = hash('sha256', $tokenAsli);
    $expiresAt = date('Y-m-d H:i:s', time() + REMEMBER_DURATION);

    try {
        $pdo->prepare("UPDATE users SET remember_token=?, remember_expires=? WHERE id=?")
            ->execute([$hashToken, $expiresAt, $userId]);
    } catch (PDOException $e) {
        // kolom remember_token/remember_expires belum ada (migrasi belum dijalankan) -
        // jangan sampai bikin proses login gagal, cukup lewati fitur "Ingat Saya" ini
        return;
    }

    $cookieValue = $userId . ':' . $tokenAsli;
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['SERVER_PORT'] ?? '') == 443;
    setcookie(REMEMBER_COOKIE_NAME, $cookieValue, [
        'expires' => time() + REMEMBER_DURATION,
        'path' => remember_cookie_path(),
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

/** Hapus token "Ingat Saya" - dipanggil saat logout, atau kalau token terbukti tidak valid/kadaluarsa */
function clear_remember_token($pdo, $userId = null) {
    if ($userId) {
        try {
            $pdo->prepare("UPDATE users SET remember_token=NULL, remember_expires=NULL WHERE id=?")->execute([$userId]);
        } catch (PDOException $e) {
            // kolom belum ada / tabel belum dimigrasi - abaikan saja, tetap lanjut hapus cookie di bawah
        }
    }
    setcookie(REMEMBER_COOKIE_NAME, '', [
        'expires' => time() - 3600,
        'path' => remember_cookie_path(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

/**
 * Kalau session sudah habis tapi cookie "Ingat Saya" masih ada & valid,
 * login-kan ulang otomatis (isi ulang $_SESSION) tanpa perlu masukkan
 * username/password lagi. Dipanggil dari auth.php di setiap halaman terproteksi.
 */
function try_remember_login($pdo) {
    if (empty($_COOKIE[REMEMBER_COOKIE_NAME])) return false;

    $parts = explode(':', $_COOKIE[REMEMBER_COOKIE_NAME], 2);
    if (count($parts) !== 2) return false;
    [$userId, $tokenAsli] = $parts;
    if (!ctype_digit($userId)) return false;

    try {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE id=? AND remember_token IS NOT NULL AND remember_expires > NOW()");
        $stmt->execute([$userId]);
        $user = $stmt->fetch();
    } catch (PDOException $e) {
        // kolom remember_token/remember_expires belum ada di database (migrasi belum
        // dijalankan) - jangan sampai bikin SELURUH APLIKASI error 500, cukup anggap
        // fitur "Ingat Saya" tidak aktif dan lanjut minta login manual seperti biasa.
        return false;
    }

    if (!$user || !hash_equals($user['remember_token'], hash('sha256', $tokenAsli))) {
        clear_remember_token($pdo, $userId); // token tidak cocok/kadaluarsa, bersihkan
        return false;
    }

    // valid - login-kan ulang & rotasi token (keamanan: token lama tidak bisa dipakai ulang)
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['user_nama'] = $user['nama_lengkap'];
    $_SESSION['user_role'] = $user['role'];
    $_SESSION['username'] = $user['username'];
    create_remember_token($pdo, $user['id']);

    return true;
}

/** Helper format Rupiah */
function rupiah($angka) {
    return 'Rp ' . number_format((float)$angka, 0, ',', '.');
}

/** Helper format tanggal Indonesia */
function tgl_indo($tanggal, $withTime = false) {
    if (!$tanggal) return '-';
    $bulan = ['','Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
    $t = strtotime($tanggal);
    $hasil = date('d', $t) . ' ' . $bulan[(int)date('n', $t)] . ' ' . date('Y', $t);
    if ($withTime) $hasil .= ', ' . date('H:i', $t);
    return $hasil;
}

/** Redirect helper */
function redirect($path) {
    header("Location: " . BASE_URL . $path);
    exit;
}

/** Generate nomor invoice unik: INV-20260813-0001 */
function generate_invoice($pdo) {
    $prefix = 'INV-' . date('Ymd') . '-';
    $stmt = $pdo->prepare("SELECT COUNT(*) as jml FROM services WHERE invoice_no LIKE ?");
    $stmt->execute([$prefix . '%']);
    $jml = (int)$stmt->fetch()['jml'] + 1;
    return $prefix . str_pad($jml, 4, '0', STR_PAD_LEFT);
}

/** Daftar status perangkat & warna badge, dipakai di banyak halaman */
function status_perangkat_label() {
    return ['diterima'=>'Diterima','proses'=>'Proses','menunggu_sparepart'=>'Menunggu Sparepart','selesai'=>'Selesai','diambil'=>'Sudah Diambil','batal'=>'Batal'];
}
function status_perangkat_color() {
    return ['diterima'=>'secondary','proses'=>'warning','menunggu_sparepart'=>'info','selesai'=>'primary','diambil'=>'success','batal'=>'danger'];
}

/**
 * Ringkas status keseluruhan invoice dari daftar status perangkat di dalamnya.
 * $daftarStatus: array status string, mis. ['diterima','selesai']
 */
function ringkas_status_invoice(array $daftarStatus) {
    if (empty($daftarStatus)) return 'diterima';
    $aktif = array_filter($daftarStatus, fn($s) => $s !== 'batal');
    if (empty($aktif)) return 'batal'; // semua dibatalkan
    if (!array_diff($aktif, ['diambil'])) return 'diambil';
    if (!array_diff($aktif, ['selesai', 'diambil'])) return 'selesai';
    if (in_array('menunggu_sparepart', $aktif)) return 'menunggu_sparepart';
    if (in_array('proses', $aktif)) return 'proses';
    return 'diterima';
}

/** Flash message sederhana */
function set_flash($type, $msg) {
    $_SESSION['flash'] = ['type' => $type, 'msg' => $msg];
}
function get_flash() {
    if (isset($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $f;
    }
    return null;
}

/**
 * Ambil pengaturan tempat service (nama, alamat, telepon, dll) dari DB.
 * Hasil di-cache dalam request yang sama agar query tidak berulang.
 */
function get_settings($pdo) {
    static $cache = null;
    if ($cache !== null) return $cache;

    $default = [
        'nama_usaha' => APP_NAME,
        'alamat' => '',
        'telepon' => '',
        'whatsapp' => '',
        'email' => '',
        'jam_operasional' => '',
        'catatan_invoice' => 'Terima kasih telah menggunakan jasa service kami.',
        'logo' => null,
    ];
    try {
        $row = $pdo->query("SELECT * FROM settings WHERE id=1")->fetch();
        $cache = $row ? array_merge($default, $row) : $default;
    } catch (Exception $e) {
        $cache = $default; // tabel belum ada (misal DB lama belum di-migrate)
    }

    // PENTING: kolom di database boleh NULL (mis. alamat/telepon belum diisi admin),
    // tapi PHP 8.1+ memicu "Deprecated: Passing null to parameter" kalau nilai NULL
    // itu dilempar ke htmlspecialchars()/trim() dkk tanpa pengaman. Field 'logo'
    // sengaja dikecualikan karena semua pemakaiannya sudah dijaga if($settings['logo']).
    foreach ($cache as $key => $val) {
        if ($key !== 'logo' && $val === null) {
            $cache[$key] = '';
        }
    }

    return $cache;
}

/**
 * Generate dump SQL lengkap (struktur + data semua tabel) memakai PDO murni,
 * tanpa bergantung command line mysqldump (aman untuk shared hosting yang
 * mematikan shell_exec/exec).
 */
function generate_backup_sql(PDO $pdo, string $dbName) {
    $output = "-- =====================================================\n";
    $output .= "-- BACKUP DATABASE: $dbName\n";
    $output .= "-- Dibuat otomatis oleh menu Backup & Restore\n";
    $output .= "-- Tanggal: " . date('Y-m-d H:i:s') . "\n";
    $output .= "-- =====================================================\n\n";
    $output .= "SET FOREIGN_KEY_CHECKS=0;\n";
    $output .= "SET NAMES utf8mb4;\n\n";

    $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
    foreach ($tables as $table) {
        // struktur tabel
        $create = $pdo->query("SHOW CREATE TABLE `$table`")->fetch();
        $output .= "-- ----------------------------\n-- Struktur tabel `$table`\n-- ----------------------------\n";
        $output .= "DROP TABLE IF EXISTS `$table`;\n";
        $output .= $create['Create Table'] . ";\n\n";

        // data tabel
        $rows = $pdo->query("SELECT * FROM `$table`")->fetchAll(PDO::FETCH_ASSOC);
        if ($rows) {
            $output .= "-- ----------------------------\n-- Data tabel `$table`\n-- ----------------------------\n";
            $cols = array_keys($rows[0]);
            $colList = '`' . implode('`, `', $cols) . '`';
            $chunks = array_chunk($rows, 200); // pecah jadi beberapa INSERT agar tidak 1 baris raksasa
            foreach ($chunks as $chunk) {
                $valueLines = [];
                foreach ($chunk as $row) {
                    $vals = array_map(function ($v) use ($pdo) {
                        return $v === null ? 'NULL' : $pdo->quote((string)$v);
                    }, array_values($row));
                    $valueLines[] = '(' . implode(', ', $vals) . ')';
                }
                $output .= "INSERT INTO `$table` ($colList) VALUES\n" . implode(",\n", $valueLines) . ";\n";
            }
            $output .= "\n";
        }
    }
    $output .= "SET FOREIGN_KEY_CHECKS=1;\n";
    return $output;
}

/**
 * Pecah teks dump SQL menjadi array statement individual, dengan benar
 * mengabaikan tanda titik-koma yang berada DI DALAM string berkutip
 * (mis. alamat pelanggan yang mengandung tanda ';'). Baris komentar (--)
 * dan baris kosong dilewati.
 */
function split_sql_statements(string $sql) {
    // buang baris komentar penuh supaya tidak ikut tercampur ke statement
    $lines = explode("\n", $sql);
    $lines = array_filter($lines, function ($line) {
        return trim($line) !== '' && strpos(ltrim($line), '--') !== 0;
    });
    $sql = implode("\n", $lines);

    $statements = [];
    $current = '';
    $inString = false;
    $stringChar = '';
    $len = strlen($sql);

    for ($i = 0; $i < $len; $i++) {
        $char = $sql[$i];
        $current .= $char;

        if ($inString) {
            if ($char === '\\' && $i + 1 < $len) {
                $current .= $sql[$i + 1];
                $i++;
                continue;
            }
            if ($char === $stringChar) {
                $inString = false;
            }
        } else {
            if ($char === "'" || $char === '"' || $char === '`') {
                $inString = true;
                $stringChar = $char;
            } elseif ($char === ';') {
                $stmt = trim(substr($current, 0, -1));
                if ($stmt !== '') $statements[] = $stmt;
                $current = '';
            }
        }
    }
    $rest = trim($current);
    if ($rest !== '') $statements[] = $rest;

    return $statements;
}

/**
 * Generate token acak aman untuk verifikasi publik invoice (dipakai di QR code TTE).
 */
function generate_verify_token() {
    return bin2hex(random_bytes(24)); // 48 karakter hex, sangat sulit ditebak
}

/**
 * Generate URL absolut (lengkap dengan domain) untuk suatu path di aplikasi ini.
 * Dibutuhkan untuk QR code (harus URL lengkap supaya bisa dibuka dari HP mana pun).
 */
function full_url($path) {
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['SERVER_PORT'] ?? '') == 443 ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    return $scheme . '://' . $host . BASE_URL . $path;
}

/**
 * Generate URL asset (CSS/JS) dengan parameter versi otomatis berdasarkan waktu
 * modifikasi file terakhir (filemtime). Ini memaksa browser & CDN/cache hosting
 * untuk selalu mengambil file baru setiap kali isinya berubah, tanpa perlu
 * purge cache manual. Contoh: asset_url('/assets/js/app.js') -> /assets/js/app.js?v=1755600000
 */
function asset_url($path) {
    $fullPath = __DIR__ . $path;
    $version = file_exists($fullPath) ? filemtime($fullPath) : time();
    return BASE_URL . $path . '?v=' . $version;
}
