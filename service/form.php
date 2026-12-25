<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../auth.php';

$id = $_GET['id'] ?? null;
$isEdit = false;
$data = [
    'invoice_no' => generate_invoice($pdo), 'customer_id' => '', 'tanggal_masuk' => date('Y-m-d'),
    'tanggal_selesai' => '', 'diskon_persen' => 0, 'diskon_nominal' => 0,
    'status_bayar' => 'belum_lunas', 'jumlah_bayar' => 0, 'catatan' => ''
];
$existingDevices = []; // dipakai untuk pre-fill JS saat edit

if ($id) {
    $stmt = $pdo->prepare("SELECT * FROM services WHERE id=?");
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if ($row) {
        $data = $row; $isEdit = true;

        $devStmt = $pdo->prepare("SELECT * FROM service_devices WHERE service_id=? ORDER BY urutan, id");
        $devStmt->execute([$id]);
        $devices = $devStmt->fetchAll();

        foreach ($devices as $dev) {
            $itemStmt = $pdo->prepare("SELECT si.*, sp.nama, sp.kode FROM service_items si JOIN spareparts sp ON sp.id=si.sparepart_id WHERE si.service_device_id=?");
            $itemStmt->execute([$dev['id']]);
            $dev['items'] = $itemStmt->fetchAll();
            $existingDevices[] = $dev;
        }
    }
}

$customers = $pdo->query("SELECT id, nama, telepon FROM customers ORDER BY nama")->fetchAll();
$spareparts = $pdo->query("SELECT id, kode, nama, stok, harga_jual FROM spareparts ORDER BY nama")->fetchAll();
$statusLabel = status_perangkat_label();

$page_title = $isEdit ? 'Edit Transaksi Service' : 'Transaksi Service Baru'; $active = 'service';
require_once __DIR__ . '/../includes/header.php';
?>

<form method="POST" action="<?= BASE_URL ?>/service/save.php" id="formService">
<input type="hidden" name="id" value="<?= $isEdit ? $id : '' ?>">
<input type="hidden" name="devices_json" id="devices_json">

<div class="row g-3">
    <div class="col-lg-8">
        <div class="card p-4 mb-3">
            <h6 class="mb-3"><i class="fa-solid fa-file-invoice"></i> Informasi Invoice</h6>
            <p class="text-muted small mb-3">1 invoice untuk 1 pelanggan, boleh berisi <b>lebih dari satu barang</b> yang diservis sekaligus.</p>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">No. Invoice</label>
                    <input type="text" class="form-control" value="<?= htmlspecialchars($data['invoice_no']) ?>" readonly>
                    <input type="hidden" name="invoice_no" value="<?= htmlspecialchars($data['invoice_no']) ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Pelanggan *</label>
                    <div class="input-group">
                        <select name="customer_id" class="form-select" required>
                            <option value="">-- Pilih Pelanggan --</option>
                            <?php foreach ($customers as $c): ?>
                                <option value="<?= $c['id'] ?>" <?= $data['customer_id']==$c['id']?'selected':'' ?>>
                                    <?= htmlspecialchars($c['nama']) ?> - <?= htmlspecialchars($c['telepon']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <a href="<?= BASE_URL ?>/customer/index.php" target="_blank" class="btn btn-outline-secondary" title="Tambah pelanggan baru"><i class="fa-solid fa-user-plus"></i></a>
                    </div>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Tanggal Masuk</label>
                    <input type="date" name="tanggal_masuk" class="form-control" value="<?= htmlspecialchars($data['tanggal_masuk']) ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Tanggal Selesai Invoice (opsional)</label>
                    <input type="date" name="tanggal_selesai" class="form-control" value="<?= htmlspecialchars($data['tanggal_selesai']) ?>">
                    <small class="text-muted">Tiap perangkat juga punya tanggal selesai sendiri di bawah.</small>
                </div>
                <div class="col-12">
                    <label class="form-label">Catatan Umum</label>
                    <textarea name="catatan" class="form-control" rows="2"><?= htmlspecialchars($data['catatan']) ?></textarea>
                </div>
            </div>
        </div>

        <!-- PERANGKAT -->
        <div class="d-flex justify-content-between align-items-center mb-2">
            <h6 class="mb-0"><i class="fa-solid fa-toolbox"></i> Perangkat yang Diservis</h6>
            <button type="button" class="btn btn-sm btn-primary" onclick="addDevice()"><i class="fa-solid fa-plus"></i> Tambah Perangkat</button>
        </div>
        <div id="devicesContainer"></div>
    </div>

    <div class="col-lg-4">
        <div class="card p-4" style="position:sticky; top:80px;">
            <h6 class="mb-3"><i class="fa-solid fa-calculator"></i> Ringkasan Biaya</h6>

            <div class="row g-2 mb-3">
                <div class="col-6">
                    <label class="form-label">Diskon (%)</label>
                    <input type="number" name="diskon_persen" id="diskon_persen" class="form-control" value="<?= (float)$data['diskon_persen'] ?>" min="0" max="100" step="0.5" onkeyup="hitungDiskonPersen()">
                </div>
                <div class="col-6">
                    <label class="form-label">Diskon (Rp)</label>
                    <input type="text" inputmode="numeric" name="diskon_nominal" id="diskon_nominal" class="form-control money-input" value="<?= (int)$data['diskon_nominal'] ?>" onkeyup="hitungTotal()">
                </div>
            </div>

            <hr>

            <div class="d-flex justify-content-between mb-1"><span>Total Biaya Jasa</span><span id="txtJasa">Rp 0</span></div>
            <div class="d-flex justify-content-between mb-1"><span>Total Sparepart</span><span id="txtSparepart">Rp 0</span></div>
            <div class="d-flex justify-content-between mb-1 text-danger"><span>Diskon</span><span id="txtDiskon">- Rp 0</span></div>
            <div class="d-flex justify-content-between fw-bold fs-5 border-top pt-2 mb-3"><span>TOTAL</span><span id="txtTotal" class="text-primary">Rp 0</span></div>

            <div class="mb-3">
                <label class="form-label">Status Pembayaran</label>
                <select name="status_bayar" id="status_bayar" class="form-select">
                    <option value="belum_lunas" <?= $data['status_bayar']=='belum_lunas'?'selected':'' ?>>Belum Bayar</option>
                    <option value="dp" <?= $data['status_bayar']=='dp'?'selected':'' ?>>DP / Sebagian</option>
                    <option value="lunas" <?= $data['status_bayar']=='lunas'?'selected':'' ?>>Lunas</option>
                </select>
            </div>
            <div class="mb-3">
                <label class="form-label">Jumlah Dibayar (Rp)</label>
                <input type="text" inputmode="numeric" name="jumlah_bayar" id="jumlah_bayar" class="form-control money-input" value="<?= (int)$data['jumlah_bayar'] ?>">
            </div>

            <button type="submit" class="btn btn-primary w-100 py-2"><i class="fa-solid fa-save"></i> Simpan Transaksi</button>
            <a href="<?= BASE_URL ?>/service/index.php" class="btn btn-outline-secondary w-100 mt-2">Batal</a>
        </div>
    </div>
</div>
</form>

<!-- Template 1 blok perangkat (hidden) -->
<template id="deviceCardTemplate">
    <div class="card p-4 mb-3 device-card">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h6 class="mb-0"><i class="fa-solid fa-mobile-screen-button"></i> Perangkat #<span class="device-number">1</span></h6>
            <button type="button" class="btn btn-sm btn-outline-danger btn-remove-device" onclick="removeDevice(this)"><i class="fa-solid fa-trash"></i> Hapus Perangkat</button>
        </div>
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label">Jenis Perangkat *</label>
                <input type="text" class="form-control dev-jenis" placeholder="TV, Laptop, HP, Kulkas, dll" required>
            </div>
            <div class="col-md-6">
                <label class="form-label">Merk / Tipe</label>
                <input type="text" class="form-control dev-merk">
            </div>
            <div class="col-md-6">
                <label class="form-label">No. Seri / IMEI</label>
                <div class="input-group">
                    <input type="text" class="form-control dev-nomor-seri" placeholder="Opsional, bisa scan barcode">
                    <button type="button" class="btn btn-outline-secondary" onclick="scanSerialForDevice(this)" title="Scan barcode/QR">
                        <i class="fa-solid fa-barcode"></i>
                    </button>
                </div>
            </div>
            <div class="col-md-6">
                <label class="form-label">Teknisi</label>
                <input type="text" class="form-control dev-teknisi">
            </div>
            <div class="col-12">
                <label class="form-label">Keluhan / Kerusakan *</label>
                <textarea class="form-control dev-kerusakan" rows="2" required></textarea>
            </div>
            <div class="col-md-4">
                <label class="form-label">Status</label>
                <select class="form-select dev-status">
                    <?php foreach ($statusLabel as $k=>$v): ?>
                        <option value="<?= $k ?>"><?= $v ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">Biaya Jasa (Rp)</label>
                <input type="text" inputmode="numeric" class="form-control money-input dev-biaya-jasa" value="0" onkeyup="hitungTotal()">
            </div>
            <div class="col-md-4">
                <label class="form-label">Garansi (hari)</label>
                <input type="number" class="form-control dev-garansi" value="0" min="0" placeholder="0 = tanpa garansi">
            </div>
            <div class="col-md-6">
                <label class="form-label">Tanggal Selesai Perangkat Ini</label>
                <input type="date" class="form-control dev-tanggal-selesai">
            </div>
            <div class="col-md-6">
                <label class="form-label">Catatan Perangkat</label>
                <input type="text" class="form-control dev-catatan">
            </div>
        </div>

        <hr>
        <div class="d-flex justify-content-between align-items-center mb-2">
            <b class="small text-muted"><i class="fa-solid fa-boxes-stacked"></i> Sparepart untuk perangkat ini</b>
            <button type="button" class="btn btn-sm btn-outline-primary" onclick="addItemRowToDevice(this)"><i class="fa-solid fa-plus"></i> Tambah Sparepart</button>
        </div>
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-1">
                <thead><tr><th style="min-width:200px">Sparepart</th><th style="width:80px">Qty</th><th>Harga Satuan</th><th>Subtotal</th><th></th></tr></thead>
                <tbody class="items-body"></tbody>
                <tfoot>
                    <tr><td colspan="3" class="text-end small fw-semibold">Total Sparepart Perangkat Ini</td><td colspan="2" class="device-sparepart-total fw-bold">Rp 0</td></tr>
                </tfoot>
            </table>
        </div>
    </div>
</template>

<!-- Template baris item sparepart (hidden) -->
<template id="itemRowTemplate">
    <tr class="item-row">
        <td>
            <select class="form-select form-select-sm sp-select" onchange="updateRow(this)">
                <option value="">-- Pilih Sparepart --</option>
                <?php foreach ($spareparts as $sp): ?>
                    <option value="<?= $sp['id'] ?>" data-harga="<?= (int) round($sp['harga_jual']) ?>" data-stok="<?= $sp['stok'] ?>">
                        <?= htmlspecialchars($sp['kode'] . ' - ' . $sp['nama']) ?> (Stok: <?= $sp['stok'] ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </td>
        <td><input type="number" class="form-control form-control-sm sp-qty" value="1" min="1" onkeyup="updateRow(this)"></td>
        <td><input type="text" inputmode="numeric" class="form-control form-control-sm sp-harga money-input" value="0" onkeyup="updateRow(this)"></td>
        <td class="sp-subtotal fw-semibold">Rp 0</td>
        <td><button type="button" class="btn btn-sm btn-outline-danger" onclick="removeRow(this)"><i class="fa-solid fa-trash"></i></button></td>
    </tr>
</template>

<script>
const existingDevices = <?= json_encode($existingDevices) ?>;
let deviceCounter = 0;

function renumberDevices() {
    document.querySelectorAll('.device-card').forEach(function (card, idx) {
        card.querySelector('.device-number').innerText = idx + 1;
    });
    // sembunyikan tombol hapus kalau cuma tersisa 1 perangkat
    const cards = document.querySelectorAll('.device-card');
    cards.forEach(function (card) {
        card.querySelector('.btn-remove-device').style.display = cards.length > 1 ? 'inline-block' : 'none';
    });
}

function addDevice(deviceData = null) {
    deviceCounter++;
    const tpl = document.getElementById('deviceCardTemplate').content.cloneNode(true);
    const card = tpl.querySelector('.device-card');

    if (deviceData) {
        card.querySelector('.dev-jenis').value = deviceData.jenis_perangkat || '';
        card.querySelector('.dev-merk').value = deviceData.merk || '';
        card.querySelector('.dev-nomor-seri').value = deviceData.nomor_seri || '';
        card.querySelector('.dev-teknisi').value = deviceData.teknisi || '';
        card.querySelector('.dev-kerusakan').value = deviceData.kerusakan || '';
        card.querySelector('.dev-status').value = deviceData.status || 'diterima';
        card.querySelector('.dev-garansi').value = deviceData.garansi_hari || 0;
        card.querySelector('.dev-tanggal-selesai').value = deviceData.tanggal_selesai || '';
        card.querySelector('.dev-catatan').value = deviceData.catatan || '';
        const biaya = Math.round(parseFloat(deviceData.biaya_jasa) || 0);
        card.querySelector('.dev-biaya-jasa').value = formatRibuan(String(biaya));
    }

    document.getElementById('devicesContainer').appendChild(card);
    const addedCard = document.getElementById('devicesContainer').lastElementChild;

    if (deviceData && deviceData.items && deviceData.items.length) {
        deviceData.items.forEach(it => addItemRowToDevice(addedCard, it));
    }

    renumberDevices();
    hitungTotal();
    return addedCard;
}

function removeDevice(btn) {
    Swal.fire({
        title: 'Hapus perangkat ini?',
        text: 'Semua sparepart yang sudah dipilih untuk perangkat ini juga akan terhapus dari form.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc2626',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Ya, Hapus',
        cancelButtonText: 'Batal'
    }).then(function (result) {
        if (result.isConfirmed) {
            btn.closest('.device-card').remove();
            renumberDevices();
            hitungTotal();
        }
    });
}

function scanSerialForDevice(btn) {
    const input = btn.closest('.input-group').querySelector('.dev-nomor-seri');
    openScanner(function (text) { input.value = text; });
}

/** target: elemen <button> "Tambah Sparepart" ATAU langsung elemen .device-card */
function addItemRowToDevice(target, item = null) {
    const card = target.classList && target.classList.contains('device-card') ? target : target.closest('.device-card');
    const itemsBody = card.querySelector('.items-body');
    const tpl = document.getElementById('itemRowTemplate').content.cloneNode(true);
    const row = tpl.querySelector('.item-row');
    if (item) {
        row.querySelector('.sp-select').value = item.sparepart_id;
        row.querySelector('.sp-qty').value = item.qty;
        const harga = Math.round(parseFloat(item.harga_satuan) || 0);
        row.querySelector('.sp-harga').value = formatRibuan(String(harga));
    }
    itemsBody.appendChild(row);
    updateRow(itemsBody.lastElementChild.querySelector('.sp-select'));
}

function removeRow(btn) {
    btn.closest('tr').remove();
    hitungTotal();
}

/** Parse input uang (sudah berformat titik ribuan, mis. "650.000") menjadi Number murni. */
function parseAngka(val) {
    return parseInt(onlyDigits(val) || '0', 10);
}

function updateRow(el) {
    const row = el.closest('tr');
    const card = el.closest('.device-card');
    const select = row.querySelector('.sp-select');
    const qtyInput = row.querySelector('.sp-qty');
    const hargaInput = row.querySelector('.sp-harga');

    if (el.classList.contains('sp-select') && select.value) {
        // selalu perbarui harga ke harga default sparepart yang baru dipilih,
        // supaya saat sparepart diganti, harga satuan ikut berubah sesuai pilihan baru
        const opt = select.options[select.selectedIndex];
        hargaInput.value = formatRibuan(String(parseAngka(opt.dataset.harga)));
    }
    formatMoneyInput(hargaInput);
    const qty = parseFloat(qtyInput.value) || 0;
    const harga = parseAngka(hargaInput.value);
    const subtotal = qty * harga;
    row.querySelector('.sp-subtotal').innerText = formatRupiah(subtotal);
    row.dataset.subtotal = subtotal;

    updateDeviceSparepartTotal(card);
    hitungTotal();
}

function updateDeviceSparepartTotal(card) {
    let total = 0;
    card.querySelectorAll('.items-body tr').forEach(r => total += parseFloat(r.dataset.subtotal || 0));
    card.querySelector('.device-sparepart-total').innerText = formatRupiah(total);
    card.dataset.spareparTotal = total;
}

function totalSemuaSparepart() {
    let total = 0;
    document.querySelectorAll('.device-card').forEach(card => {
        updateDeviceSparepartTotal(card);
        total += parseFloat(card.dataset.spareparTotal || 0);
    });
    return total;
}

function totalSemuaJasa() {
    let total = 0;
    document.querySelectorAll('.dev-biaya-jasa').forEach(el => total += parseAngka(el.value));
    return total;
}

function hitungDiskonPersen() {
    const persen = parseFloat(document.getElementById('diskon_persen').value) || 0;
    const subtotal = totalSemuaJasa() + totalSemuaSparepart();
    const nominal = Math.round(subtotal * persen / 100);
    document.getElementById('diskon_nominal').value = formatRibuan(String(nominal));
    hitungTotal();
}

function hitungTotal() {
    const jasa = totalSemuaJasa();
    const sparepart = totalSemuaSparepart();
    const diskon = parseAngka(document.getElementById('diskon_nominal').value);
    const total = Math.max(0, jasa + sparepart - diskon);

    document.getElementById('txtJasa').innerText = formatRupiah(jasa);
    document.getElementById('txtSparepart').innerText = formatRupiah(sparepart);
    document.getElementById('txtDiskon').innerText = '- ' + formatRupiah(diskon);
    document.getElementById('txtTotal').innerText = formatRupiah(total);
}

function collectDevicesData() {
    const devices = [];
    document.querySelectorAll('.device-card').forEach(function (card) {
        const items = [];
        card.querySelectorAll('.items-body tr').forEach(function (row) {
            const spId = row.querySelector('.sp-select').value;
            if (!spId) return;
            items.push({
                sparepart_id: spId,
                qty: parseInt(row.querySelector('.sp-qty').value) || 1,
                harga: parseAngka(row.querySelector('.sp-harga').value)
            });
        });
        devices.push({
            jenis_perangkat: card.querySelector('.dev-jenis').value.trim(),
            merk: card.querySelector('.dev-merk').value.trim(),
            nomor_seri: card.querySelector('.dev-nomor-seri').value.trim(),
            kerusakan: card.querySelector('.dev-kerusakan').value.trim(),
            teknisi: card.querySelector('.dev-teknisi').value.trim(),
            status: card.querySelector('.dev-status').value,
            biaya_jasa: parseAngka(card.querySelector('.dev-biaya-jasa').value),
            garansi_hari: parseInt(card.querySelector('.dev-garansi').value) || 0,
            tanggal_selesai: card.querySelector('.dev-tanggal-selesai').value,
            catatan: card.querySelector('.dev-catatan').value.trim(),
            items: items
        });
    });
    return devices;
}

document.getElementById('formService').addEventListener('submit', function (e) {
    // SELALU cegah submit native dulu. Baru diizinkan lanjut (submit manual)
    // setelah data perangkat berhasil dikumpulkan tanpa error. Ini mencegah
    // form terkirim kosong ke server kalau ada error JS di tengah proses.
    e.preventDefault();
    try {
        const devices = collectDevicesData();
        if (devices.length === 0) {
            Swal.fire('Belum Ada Perangkat', 'Tambahkan minimal 1 perangkat yang diservis sebelum menyimpan.', 'warning');
            return;
        }
        document.getElementById('devices_json').value = JSON.stringify(devices);
        e.target.submit();
    } catch (err) {
        console.error('Gagal mengumpulkan data perangkat:', err);
        Swal.fire({
            icon: 'error',
            title: 'Gagal Menyiapkan Data',
            html: 'Terjadi error teknis saat mengumpulkan data perangkat:<br><code>' + (err && err.message ? err.message : err) + '</code><br><br>Silakan screenshot pesan ini dan laporkan.'
        });
    }
});

// ditunda sampai DOMContentLoaded agar app.js (formatRibuan/onlyDigits) & scanner.js sudah termuat
document.addEventListener('DOMContentLoaded', function () {
    if (existingDevices.length > 0) {
        existingDevices.forEach(dev => addDevice(dev));
    } else {
        addDevice(); // transaksi baru: mulai dengan 1 blok perangkat kosong
    }
    hitungTotal();
});
</script>

<?php require_once __DIR__ . '/../includes/scanner_modal.php'; ?>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
