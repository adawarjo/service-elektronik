<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../auth.php';

$user = current_user();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password_lama = $_POST['password_lama'] ?? '';
    $password_baru = $_POST['password_baru'] ?? '';
    $password_konfirmasi = $_POST['password_konfirmasi'] ?? '';

    $stmt = $pdo->prepare("SELECT * FROM users WHERE id=?");
    $stmt->execute([$user['id']]);
    $row = $stmt->fetch();

    if (!$row || !password_verify($password_lama, $row['password'])) {
        $error = 'Password lama yang Anda masukkan salah.';
    } elseif (strlen($password_baru) < 6) {
        $error = 'Password baru minimal 6 karakter.';
    } elseif ($password_baru !== $password_konfirmasi) {
        $error = 'Konfirmasi password baru tidak cocok.';
    } elseif (password_verify($password_baru, $row['password'])) {
        $error = 'Password baru tidak boleh sama dengan password lama.';
    } else {
        $hash = password_hash($password_baru, PASSWORD_DEFAULT);
        $pdo->prepare("UPDATE users SET password=? WHERE id=?")->execute([$hash, $user['id']]);
        // batalkan token "Ingat Saya" yang lama demi keamanan (mis. kalau perangkat lama hilang/dipinjam)
        clear_remember_token($pdo, $user['id']);
        set_flash('success', 'Password berhasil diubah. Silakan gunakan password baru Anda saat login berikutnya.');
        redirect('/account/password.php');
    }
}

$page_title = 'Ganti Password'; $active = '';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="card p-4" style="max-width:500px;">
    <h6 class="mb-1"><i class="fa-solid fa-key"></i> Ganti Password</h6>
    <p class="text-muted small mb-3">Untuk akun: <b><?= htmlspecialchars($user['username']) ?></b> (<?= htmlspecialchars($user['nama']) ?>)</p>

    <?php if ($error): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>

    <form method="POST">
        <div class="mb-3">
            <label class="form-label">Password Lama *</label>
            <div class="input-group">
                <input type="password" name="password_lama" id="password_lama" class="form-control" required autocomplete="current-password">
                <button type="button" class="btn btn-outline-secondary toggle-password" data-target="password_lama"><i class="fa-solid fa-eye"></i></button>
            </div>
        </div>
        <div class="mb-3">
            <label class="form-label">Password Baru *</label>
            <div class="input-group">
                <input type="password" name="password_baru" id="password_baru" class="form-control" required minlength="6" autocomplete="new-password">
                <button type="button" class="btn btn-outline-secondary toggle-password" data-target="password_baru"><i class="fa-solid fa-eye"></i></button>
            </div>
            <small class="text-muted">Minimal 6 karakter.</small>
        </div>
        <div class="mb-3">
            <label class="form-label">Konfirmasi Password Baru *</label>
            <div class="input-group">
                <input type="password" name="password_konfirmasi" id="password_konfirmasi" class="form-control" required minlength="6" autocomplete="new-password">
                <button type="button" class="btn btn-outline-secondary toggle-password" data-target="password_konfirmasi"><i class="fa-solid fa-eye"></i></button>
            </div>
        </div>
        <button type="submit" class="btn btn-primary px-4"><i class="fa-solid fa-save"></i> Simpan Password Baru</button>
        <a href="<?= BASE_URL ?>/index.php" class="btn btn-outline-secondary px-4">Batal</a>
    </form>
</div>

<script>
document.querySelectorAll('.toggle-password').forEach(function (btn) {
    btn.addEventListener('click', function () {
        const input = document.getElementById(btn.dataset.target);
        const icon = btn.querySelector('i');
        if (input.type === 'password') {
            input.type = 'text';
            icon.classList.replace('fa-eye', 'fa-eye-slash');
        } else {
            input.type = 'password';
            icon.classList.replace('fa-eye-slash', 'fa-eye');
        }
    });
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
