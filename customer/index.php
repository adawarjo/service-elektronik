<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../auth.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = $_POST['id'] ?? null;
    $nama = trim($_POST['nama']);
    $telepon = trim($_POST['telepon']);
    $alamat = trim($_POST['alamat']);

    if ($nama === '' || $telepon === '') {
        set_flash('danger', 'Nama dan No. Telepon wajib diisi.');
    } else {
        // cek duplikasi nomor telepon (soft-check: tetap boleh disimpan, tapi diberi peringatan
        // supaya admin sadar kalau ternyata sudah ada pelanggan lain dengan nomor yang sama)
        $dupStmt = $pdo->prepare("SELECT nama FROM customers WHERE telepon = ? AND id != ?");
        $dupStmt->execute([$telepon, $id ?: 0]);
        $duplikat = $dupStmt->fetch();

        try {
            if ($id) {
                $pdo->prepare("UPDATE customers SET nama=?, telepon=?, alamat=? WHERE id=?")->execute([$nama, $telepon, $alamat, $id]);
                $msg = 'Data pelanggan diperbarui.';
            } else {
                $pdo->prepare("INSERT INTO customers (nama, telepon, alamat) VALUES (?,?,?)")->execute([$nama, $telepon, $alamat]);
                $msg = 'Pelanggan baru ditambahkan.';
            }
            if ($duplikat) {
                $msg .= ' Perhatian: nomor telepon ini juga terdaftar atas nama "' . $duplikat['nama'] . '" — cek jangan sampai data ganda.';
                set_flash('warning', $msg);
            } else {
                set_flash('success', $msg);
            }
        } catch (PDOException $e) {
            set_flash('danger', 'Gagal menyimpan data pelanggan: ' . $e->getMessage());
        }
    }
    redirect('/customer/index.php');
}

$search = trim($_GET['q'] ?? '');
$sql = "SELECT c.*, (SELECT COUNT(*) FROM services s WHERE s.customer_id=c.id) as total_service FROM customers c WHERE 1=1";
$params = [];
if ($search !== '') { $sql .= " AND (nama LIKE ? OR telepon LIKE ?)"; $params = ["%$search%", "%$search%"]; }
$sql .= " ORDER BY nama ASC";
$stmt = $pdo->prepare($sql); $stmt->execute($params);
$customers = $stmt->fetchAll();

$page_title = 'Data Pelanggan'; $active = 'customer';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="card p-3">
    <div class="d-flex flex-wrap gap-2 justify-content-between align-items-center mb-3">
        <form class="d-flex gap-2 flex-grow-1" style="max-width:400px" method="GET">
            <input type="text" name="q" class="form-control" placeholder="Cari nama/telepon..." value="<?= htmlspecialchars($search) ?>">
            <button class="btn btn-outline-secondary"><i class="fa-solid fa-search"></i></button>
        </form>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalCustomer" onclick="resetForm()">
            <i class="fa-solid fa-plus"></i> Tambah Pelanggan
        </button>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Nama</th><th>Telepon</th><th>Alamat</th><th>Total Service</th><th class="no-print">Aksi</th></tr></thead>
            <tbody>
            <?php foreach ($customers as $c): ?>
                <tr>
                    <td><?= htmlspecialchars($c['nama']) ?></td>
                    <td><?= htmlspecialchars($c['telepon']) ?></td>
                    <td><?= htmlspecialchars($c['alamat'] ?: '-') ?></td>
                    <td><span class="badge bg-primary badge-status"><?= $c['total_service'] ?>x</span></td>
                    <td class="no-print">
                        <div class="d-flex gap-1">
                            <a href="<?= BASE_URL ?>/riwayat/index.php?customer_id=<?= $c['id'] ?>" class="btn btn-sm btn-outline-secondary" title="Riwayat Service"><i class="fa-solid fa-clock-rotate-left"></i></a>
                            <button class="btn btn-sm btn-outline-primary" onclick='editCustomer(<?= json_encode($c, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)' title="Edit"><i class="fa-solid fa-pen"></i></button>
                            <a href="<?= BASE_URL ?>/customer/delete.php?id=<?= $c['id'] ?>" class="btn btn-sm btn-outline-danger btn-delete" data-msg="Hapus data pelanggan <?= htmlspecialchars($c['nama'], ENT_QUOTES) ?>? Tindakan ini tidak bisa dibatalkan." title="Hapus"><i class="fa-solid fa-trash"></i></a>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (empty($customers)): ?>
                <tr><td colspan="5" class="text-center text-muted py-3">Belum ada pelanggan</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- MODAL -->
<div class="modal fade" id="modalCustomer" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalTitle">Tambah Pelanggan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="id" id="f_id">
                    <div class="mb-3">
                        <label class="form-label">Nama *</label>
                        <input type="text" name="nama" id="f_nama" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">No. Telepon *</label>
                        <input type="text" name="telepon" id="f_telepon" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Alamat</label>
                        <textarea name="alamat" id="f_alamat" class="form-control" rows="2"></textarea>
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

<script>
function resetForm() {
    document.getElementById('modalTitle').innerText = 'Tambah Pelanggan';
    document.getElementById('f_id').value = '';
    document.getElementById('f_nama').value = '';
    document.getElementById('f_telepon').value = '';
    document.getElementById('f_alamat').value = '';
}
function editCustomer(c) {
    document.getElementById('modalTitle').innerText = 'Edit Pelanggan';
    document.getElementById('f_id').value = c.id;
    document.getElementById('f_nama').value = c.nama || '';
    document.getElementById('f_telepon').value = c.telepon || '';
    document.getElementById('f_alamat').value = c.alamat || '';
    new bootstrap.Modal(document.getElementById('modalCustomer')).show();
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
