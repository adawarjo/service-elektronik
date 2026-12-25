<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../auth.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'save';

    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $cek = $pdo->prepare("SELECT COUNT(*) c FROM spareparts WHERE kategori_id=?");
        $cek->execute([$id]);
        $jumlahDipakai = (int)$cek->fetch()['c'];
        if ($jumlahDipakai > 0) {
            set_flash('danger', "Kategori tidak bisa dihapus, masih dipakai oleh $jumlahDipakai sparepart. Ubah dulu kategori sparepart tsb, atau kategori akan otomatis kosong jika tetap dihapus.");
            // tetap izinkan hapus (kategori_id akan otomatis NULL via ON DELETE SET NULL), tapi beri peringatan dulu di atas
        }
        $pdo->prepare("DELETE FROM kategori_sparepart WHERE id=?")->execute([$id]);
        if ($jumlahDipakai == 0) set_flash('success', 'Kategori berhasil dihapus.');
        redirect('/kategori/index.php');
    }

    $id = $_POST['id'] ?? null;
    $nama = trim($_POST['nama']);
    $keterangan = trim($_POST['keterangan']);

    if ($nama === '') {
        set_flash('danger', 'Nama kategori wajib diisi.');
    } else {
        try {
            if ($id) {
                $pdo->prepare("UPDATE kategori_sparepart SET nama=?, keterangan=? WHERE id=?")->execute([$nama, $keterangan, $id]);
                set_flash('success', 'Kategori berhasil diperbarui.');
            } else {
                $pdo->prepare("INSERT INTO kategori_sparepart (nama, keterangan) VALUES (?,?)")->execute([$nama, $keterangan]);
                set_flash('success', 'Kategori baru berhasil ditambahkan.');
            }
        } catch (PDOException $e) {
            set_flash('danger', str_contains($e->getMessage(), 'Duplicate') ? 'Nama kategori sudah ada.' : 'Gagal menyimpan: ' . $e->getMessage());
        }
    }
    redirect('/kategori/index.php');
}

$search = trim($_GET['q'] ?? '');
$sql = "
    SELECT k.*, (SELECT COUNT(*) FROM spareparts sp WHERE sp.kategori_id = k.id) as jumlah_sparepart
    FROM kategori_sparepart k WHERE 1=1
";
$params = [];
if ($search !== '') { $sql .= " AND k.nama LIKE ?"; $params[] = "%$search%"; }
$sql .= " ORDER BY k.nama ASC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$kategoriList = $stmt->fetchAll();

$page_title = 'Kategori Sparepart'; $active = 'kategori';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="card p-3">
    <div class="d-flex flex-wrap gap-2 justify-content-between align-items-center mb-3">
        <form class="d-flex gap-2 flex-grow-1" style="max-width:400px" method="GET">
            <input type="text" name="q" class="form-control" placeholder="Cari nama kategori..." value="<?= htmlspecialchars($search) ?>">
            <button class="btn btn-outline-secondary"><i class="fa-solid fa-search"></i></button>
        </form>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalKategori" onclick="resetForm()">
            <i class="fa-solid fa-plus"></i> Tambah Kategori
        </button>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Nama Kategori</th><th>Keterangan</th><th>Jumlah Sparepart</th><th class="no-print">Aksi</th></tr></thead>
            <tbody>
            <?php foreach ($kategoriList as $k): ?>
                <tr>
                    <td class="fw-semibold"><?= htmlspecialchars($k['nama']) ?></td>
                    <td class="text-muted"><?= htmlspecialchars($k['keterangan'] ?: '-') ?></td>
                    <td><span class="badge bg-primary badge-status"><?= $k['jumlah_sparepart'] ?> item</span></td>
                    <td class="no-print">
                        <div class="d-flex gap-1">
                            <button class="btn btn-sm btn-outline-primary" onclick='editKategori(<?= json_encode($k, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)' title="Edit"><i class="fa-solid fa-pen"></i></button>
                            <button class="btn btn-sm btn-outline-danger btn-delete-kategori" data-id="<?= $k['id'] ?>" data-nama="<?= htmlspecialchars($k['nama'], ENT_QUOTES) ?>" data-jumlah="<?= $k['jumlah_sparepart'] ?>" title="Hapus"><i class="fa-solid fa-trash"></i></button>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (empty($kategoriList)): ?>
                <tr><td colspan="4" class="text-center text-muted py-3">Belum ada kategori. Klik "Tambah Kategori" untuk membuat yang pertama.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- MODAL TAMBAH/EDIT -->
<div class="modal fade" id="modalKategori" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalTitle">Tambah Kategori</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="id" id="f_id">
                    <div class="mb-3">
                        <label class="form-label">Nama Kategori *</label>
                        <input type="text" name="nama" id="f_nama" class="form-control" placeholder="Contoh: TV, Laptop, HP, Kulkas" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Keterangan</label>
                        <textarea name="keterangan" id="f_keterangan" class="form-control" rows="2" placeholder="Opsional"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- FORM TERSEMBUNYI UTK HAPUS -->
<form method="POST" id="formHapusKategori" style="display:none;">
    <input type="hidden" name="action" value="delete">
    <input type="hidden" name="id" id="hapus_id">
</form>

<script>
function resetForm() {
    document.getElementById('modalTitle').innerText = 'Tambah Kategori';
    document.getElementById('f_id').value = '';
    document.getElementById('f_nama').value = '';
    document.getElementById('f_keterangan').value = '';
}
function editKategori(k) {
    document.getElementById('modalTitle').innerText = 'Edit Kategori';
    document.getElementById('f_id').value = k.id;
    document.getElementById('f_nama').value = k.nama;
    document.getElementById('f_keterangan').value = k.keterangan || '';
    new bootstrap.Modal(document.getElementById('modalKategori')).show();
}

document.querySelectorAll('.btn-delete-kategori').forEach(function (btn) {
    btn.addEventListener('click', function () {
        const nama = btn.dataset.nama;
        const jumlah = parseInt(btn.dataset.jumlah, 10);
        const pesan = jumlah > 0
            ? `Kategori "${nama}" masih dipakai oleh ${jumlah} sparepart. Kalau tetap dihapus, sparepart tsb akan jadi tanpa kategori (bukan dihapus). Lanjutkan?`
            : `Hapus kategori "${nama}"?`;
        Swal.fire({
            title: 'Yakin ingin menghapus?',
            text: pesan,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc2626',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Ya, Hapus',
            cancelButtonText: 'Batal'
        }).then(function (result) {
            if (result.isConfirmed) {
                document.getElementById('hapus_id').value = btn.dataset.id;
                document.getElementById('formHapusKategori').submit();
            }
        });
    });
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
