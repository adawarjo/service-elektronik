<?php
require_once __DIR__ . '/../config.php';

if (isset($_SESSION['user_id']) || try_remember_login($pdo)) {
    redirect('/index.php');
}

$settings = get_settings($pdo);

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $ingatSaya = isset($_POST['ingat_saya']);

    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_nama'] = $user['nama_lengkap'];
        $_SESSION['user_role'] = $user['role'];
        $_SESSION['username'] = $user['username'];
        if ($ingatSaya) {
            create_remember_token($pdo, $user['id']);
        }
        redirect('/index.php');
    } else {
        $error = 'Username atau password salah.';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login - <?= htmlspecialchars($settings['nama_usaha']) ?></title>

<!-- PWA -->
<link rel="manifest" href="<?= BASE_URL ?>/manifest.php">
<meta name="theme-color" content="#2563eb">
<link rel="icon" href="<?= BASE_URL ?>/assets/icons/favicon-32.png" sizes="32x32">
<link rel="apple-touch-icon" href="<?= BASE_URL ?>/assets/icons/apple-touch-icon.png">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
<meta name="apple-mobile-web-app-title" content="ServiceKu">

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
<script>
if ('serviceWorker' in navigator) {
    window.addEventListener('load', function () {
        navigator.serviceWorker.register('<?= BASE_URL ?>/sw.js').catch(function (err) {
            console.warn('Gagal mendaftarkan Service Worker:', err);
        });
    });
}
</script>
<style>
    body {
        min-height: 100vh;
        display: flex;
        align-items: center;
        background: linear-gradient(135deg, #1e3a5f 0%, #0d1b2a 100%);
    }
    .login-card {
        border: none;
        border-radius: 16px;
        box-shadow: 0 20px 50px rgba(0,0,0,0.3);
        overflow: hidden;
    }
    .login-brand {
        background: linear-gradient(135deg, #2563eb, #1e40af);
        color: #fff;
        padding: 2.5rem 2rem;
    }
    .login-brand i { font-size: 3rem; }
    .btn-primary { background: #2563eb; border-color: #2563eb; }
    .btn-primary:hover { background: #1e40af; border-color: #1e40af; }
</style>
</head>
<body>
<div class="container">
    <div class="row justify-content-center">
        <div class="col-11 col-sm-8 col-md-6 col-lg-4">
            <div class="card login-card">
                <div class="login-brand text-center">
                    <?php if ($settings['logo']): ?>
                        <img src="<?= BASE_URL ?>/uploads/<?= htmlspecialchars($settings['logo']) ?>" alt="Logo" style="width:56px;height:56px;object-fit:cover;border-radius:10px;">
                    <?php else: ?>
                        <i class="fa-solid fa-screwdriver-wrench"></i>
                    <?php endif; ?>
                    <h4 class="mt-2 mb-0 fw-bold"><?= htmlspecialchars($settings['nama_usaha']) ?></h4>
                    <small><?= htmlspecialchars($settings['alamat'] ?: 'Kelola service, stok & keuangan dalam satu sistem') ?></small>
                </div>
                <div class="card-body p-4">
                    <?php if ($error): ?>
                        <div class="alert alert-danger py-2"><?= htmlspecialchars($error) ?></div>
                    <?php endif; ?>
                    <form method="POST" action="<?= BASE_URL ?>/auth/login.php" autocomplete="on">
                        <div class="mb-3">
                            <label class="form-label">Username</label>
                            <input type="text" class="form-control" name="username" autocomplete="section-serviceku username" required autofocus>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Password</label>
                            <input type="password" class="form-control" name="password" autocomplete="section-serviceku current-password" required>
                        </div>
                        <div class="mb-3 form-check">
                            <input type="checkbox" class="form-check-input" name="ingat_saya" id="ingat_saya" value="1" checked>
                            <label class="form-check-label" for="ingat_saya">Ingat saya selama 1 hari</label>
                        </div>
                        <button type="submit" class="btn btn-primary w-100 py-2">
                            <i class="fa-solid fa-right-to-bracket"></i> Masuk
                        </button>
                    </form>
                    <p class="text-center text-muted mt-3 mb-0" style="font-size:.85rem;">
                        Default: <b>admin</b> / <b>admin123</b>
                    </p>
                </div>
            </div>
            <p class="text-center text-muted mt-3" style="font-size:.8rem;">v<?= APP_VERSION ?></p>
            <button id="btnInstallPWA" class="btn btn-outline-light btn-sm w-100 d-none">
                <i class="fa-solid fa-mobile-screen-button"></i> Install Aplikasi ke HP Ini
            </button>
        </div>
    </div>
</div>
<script>
window.addEventListener('beforeinstallprompt', function (e) {
    e.preventDefault();
    window.deferredInstallPrompt = e;
    const btn = document.getElementById('btnInstallPWA');
    if (btn) btn.classList.remove('d-none');
});
document.getElementById('btnInstallPWA').addEventListener('click', function () {
    if (!window.deferredInstallPrompt) return;
    window.deferredInstallPrompt.prompt();
    window.deferredInstallPrompt.userChoice.then(function () {
        window.deferredInstallPrompt = null;
        document.getElementById('btnInstallPWA').classList.add('d-none');
    });
});
</script>
</body>
</html>
