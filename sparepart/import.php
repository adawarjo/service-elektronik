<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../auth.php';

$result = null; // hasil import setelah diproses

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['csv_file'])) {
    $file = $_FILES['csv_file'];

    if ($file['error'] !== UPLOAD_ERR_OK) {
        set_flash('danger', 'Gagal mengunggah file. Coba lagi.');
        redirect('/sparepart/import.php');
    }

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if ($ext !== 'csv') {
        set_flash('danger', 'File harus berformat .csv');
        redirect('/sparepart/import.php');
    }

    $handle = fopen($file['tmp_name'], 'r');
    if (!$handle) {
        set_flash('danger', 'File tidak dapat dibaca.');
        redirect('/sparepart/import.php');
    }

    // deteksi delimiter otomatis (koma atau titik koma) dari baris pertama
    $firstLine = fgets($handle);
    $delimiter = substr_count($firstLine, ';') > substr_count($firstLine, ',') ? ';' : ',';
    rewind($handle);

    $header = fgetcsv($handle, 0, $delimiter);
    // bersihkan BOM & normalisasi header ke lowercase
    if ($header) {
        $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', $header[0]);
        $header = array_map(fn($h) => strtolower(trim($h)), $header);
    }

    $expectedCols = ['kode', 'nama', 'kategori', 'satuan', 'stok', 'stok_minimum', 'harga_beli', 'harga_jual'];
    $colIndex = [];
    foreach ($expectedCols as $col) {
        $idx = array_search($col, $header);
        $colIndex[$col] = $idx !== false ? $idx : null;
    }

    if ($colIndex['kode'] === null || $colIndex['nama'] === null) {
        fclose($handle);
        set_flash('danger', 'Format CSV tidak valid. Kolom "kode" dan "nama" wajib ada. Unduh template untuk contoh format yang benar.');
        redirect('/sparepart/import.php');
    }

    $inserted = 0; $updated = 0; $errors = []; $rowNum = 1;

    $pdo->beginTransaction();
    try {
        while (($row = fgetcsv($handle, 0, $delimiter)) !== false) {
            $rowNum++;
            if (count($row) === 1 && trim($row[0]) === '') continue; // baris kosong

            $get = function ($col) use ($row, $colIndex) {
                $i = $colIndex[$col];
                return ($i !== null && isset($row[$i])) ? trim($row[$i]) : '';
            };

            $kode = $get('kode');
            $nama = $get('nama');
            $kategoriNama = trim($get('kategori'));
            $satuan = $get('satuan') ?: 'pcs';
            $stok = (int) preg_replace('/[^0-9\-]/', '', $get('stok') ?: '0');
            $stok_minimum = (int) preg_replace('/[^0-9\-]/', '', $get('stok_minimum') ?: '3');
            $harga_beli = (float) preg_replace('/[^0-9.]/', '', $get('harga_beli') ?: '0');
            $harga_jual = (float) preg_replace('/[^0-9.]/', '', $get('harga_jual') ?: '0');

            if ($kode === '' || $nama === '') {
                $errors[] = "Baris $rowNum: kode/nama kosong, dilewati.";
                continue;
            }

            // cari/buat kategori berdasarkan nama teks di kolom CSV
            $kategori_id = null;
            if ($kategoriNama !== '') {
                $catStmt = $pdo->prepare("SELECT id FROM kategori_sparepart WHERE nama = ?");
                $catStmt->execute([$kategoriNama]);
                $cat = $catStmt->fetch();
                if ($cat) {
                    $kategori_id = $cat['id'];
                } else {
                    $pdo->prepare("INSERT INTO kategori_sparepart (nama) VALUES (?)")->execute([$kategoriNama]);
                    $kategori_id = $pdo->lastInsertId();
                }
            }

            $stmt = $pdo->prepare("SELECT * FROM spareparts WHERE kode = ?");
            $stmt->execute([$kode]);
            $existing = $stmt->fetch();

            if ($existing) {
                // update data master
                $pdo->prepare("UPDATE spareparts SET nama=?, kategori_id=?, satuan=?, stok_minimum=?, harga_beli=?, harga_jual=? WHERE id=?")
                    ->execute([$nama, $kategori_id, $satuan, $stok_minimum, $harga_beli, $harga_jual, $existing['id']]);

                // jika stok di CSV berbeda dari stok saat ini, catat sebagai penyesuaian stok (audit trail)
                $selisih = $stok - (int)$existing['stok'];
                if ($selisih !== 0) {
                    $jenis = $selisih > 0 ? 'masuk' : 'keluar';
                    $pdo->prepare("UPDATE spareparts SET stok=? WHERE id=?")->execute([$stok, $existing['id']]);
                    $pdo->prepare("INSERT INTO stock_movements (sparepart_id, jenis, qty, keterangan, referensi, user_id) VALUES (?,?,?,?,?,?)")
                        ->execute([$existing['id'], $jenis, abs($selisih), 'Penyesuaian dari Import CSV', 'IMPORT-CSV', $_SESSION['user_id']]);
                }
                $updated++;
            } else {
                $stmt = $pdo->prepare("INSERT INTO spareparts (kode, nama, kategori_id, satuan, stok, stok_minimum, harga_beli, harga_jual) VALUES (?,?,?,?,?,?,?,?)");
                $stmt->execute([$kode, $nama, $kategori_id, $satuan, $stok, $stok_minimum, $harga_beli, $harga_jual]);
                $newId = $pdo->lastInsertId();
                if ($stok > 0) {
                    $pdo->prepare("INSERT INTO stock_movements (sparepart_id, jenis, qty, keterangan, referensi, user_id) VALUES (?,?,?,?,?,?)")
                        ->execute([$newId, 'masuk', $stok, 'Stok awal dari Import CSV', 'IMPORT-CSV', $_SESSION['user_id']]);
                }
                $inserted++;
            }
        }
        $pdo->commit();
        fclose($handle);
        $result = ['inserted' => $inserted, 'updated' => $updated, 'errors' => $errors];
    } catch (Exception $e) {
        $pdo->rollBack();
        fclose($handle);
        set_flash('danger', 'Import gagal: ' . $e->getMessage());
        redirect('/sparepart/import.php');
    }
}

$page_title = 'Import CSV Sparepart'; $active = 'sparepart';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="row g-3">
    <div class="col-lg-6">
        <div class="card p-4">
            <h6 class="mb-3"><i class="fa-solid fa-file-csv"></i> Upload File CSV</h6>

            <?php if ($result): ?>
                <div class="alert alert-success">
                    <i class="fa-solid fa-circle-check"></i>
                    Import selesai: <b><?= $result['inserted'] ?></b> sparepart baru ditambahkan,
                    <b><?= $result['updated'] ?></b> sparepart diperbarui.
                </div>
                <?php if (!empty($result['errors'])): ?>
                    <div class="alert alert-warning">
                        <b>Baris dilewati:</b>
                        <ul class="mb-0 mt-1">
                            <?php foreach ($result['errors'] as $err): ?>
                                <li><?= htmlspecialchars($err) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>
                <a href="<?= BASE_URL ?>/sparepart/index.php" class="btn btn-primary w-100"><i class="fa-solid fa-list"></i> Lihat Daftar Sparepart</a>
                <a href="<?= BASE_URL ?>/sparepart/import.php" class="btn btn-outline-secondary w-100 mt-2">Import File Lain</a>
            <?php else: ?>
                <form method="POST" enctype="multipart/form-data">
                    <div class="mb-3">
                        <label class="form-label">Pilih File CSV</label>
                        <input type="file" name="csv_file" accept=".csv" class="form-control" required>
                    </div>
                    <button type="submit" class="btn btn-primary w-100"><i class="fa-solid fa-upload"></i> Proses Import</button>
                    <a href="<?= BASE_URL ?>/sparepart/index.php" class="btn btn-outline-secondary w-100 mt-2">Batal</a>
                </form>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card p-4">
            <h6 class="mb-3"><i class="fa-solid fa-circle-info"></i> Panduan Format CSV</h6>
            <p class="text-muted small">Baris pertama harus berisi nama kolom berikut (urutan bebas), dipisahkan koma atau titik koma:</p>
            <div class="table-responsive mb-3">
                <table class="table table-sm table-bordered">
                    <thead><tr><th>Kolom</th><th>Wajib</th><th>Keterangan</th></tr></thead>
                    <tbody>
                        <tr><td><code>kode</code></td><td><span class="badge bg-danger">Ya</span></td><td>Kode unik sparepart</td></tr>
                        <tr><td><code>nama</code></td><td><span class="badge bg-danger">Ya</span></td><td>Nama sparepart</td></tr>
                        <tr><td><code>kategori</code></td><td>Tidak</td><td>Nama kategori (teks). Kalau belum ada, otomatis dibuat baru</td></tr>
                        <tr><td><code>satuan</code></td><td>Tidak</td><td>Default: pcs</td></tr>
                        <tr><td><code>stok</code></td><td>Tidak</td><td>Jumlah stok (angka)</td></tr>
                        <tr><td><code>stok_minimum</code></td><td>Tidak</td><td>Ambang batas alert stok menipis</td></tr>
                        <tr><td><code>harga_beli</code></td><td>Tidak</td><td>Harga modal (angka)</td></tr>
                        <tr><td><code>harga_jual</code></td><td>Tidak</td><td>Harga jual ke pelanggan (angka)</td></tr>
                    </tbody>
                </table>
            </div>
            <div class="alert alert-info small mb-3">
                <b>Kode sudah ada?</b> Data akan diperbarui (update), dan selisih stok otomatis tercatat di riwayat mutasi.<br>
                <b>Kode baru?</b> Sparepart baru akan ditambahkan.
            </div>
            <a href="<?= BASE_URL ?>/sparepart/template_csv.php" class="btn btn-outline-success w-100">
                <i class="fa-solid fa-download"></i> Unduh Template CSV
            </a>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
