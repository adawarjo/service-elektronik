/**
 * Scanner nomor seri / barcode via kamera.
 * Dipakai bersama di halaman Riwayat Service & Form Transaksi Service.
 *
 * Cara pakai dari halaman lain:
 *   openScanner(function(hasilTeks) {
 *       document.getElementById('targetInput').value = hasilTeks;
 *   });
 */
let _html5QrCode = null;
let _scannerCallback = null;

function openScanner(onResult) {
    _scannerCallback = onResult;
    const modalEl = document.getElementById('modalScanner');
    if (!modalEl) {
        console.error('Modal scanner tidak ditemukan di halaman ini.');
        if (window.Swal) Swal.fire('Gagal', 'Komponen scanner tidak ditemukan di halaman ini.', 'error');
        return;
    }
    if (typeof bootstrap === 'undefined') {
        console.error('Bootstrap JS belum termuat.');
        if (window.Swal) Swal.fire('Gagal Membuka Scanner', 'Komponen Bootstrap belum termuat. Coba muat ulang halaman (refresh).', 'error');
        return;
    }

    const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
    const statusEl = document.getElementById('scannerStatus');
    const manualInput = document.getElementById('scannerManualInput');
    if (manualInput) manualInput.value = '';

    if (typeof Html5Qrcode === 'undefined') {
        // library scanner gagal dimuat (kemungkinan CDN diblokir jaringan) - tetap buka modal, tapi hanya mode manual
        if (statusEl) {
            statusEl.innerHTML = '<span class="text-danger"><i class="fa-solid fa-triangle-exclamation"></i> Library kamera gagal dimuat (kemungkinan koneksi internet/CDN diblokir). Silakan ketik manual di bawah, atau muat ulang halaman.</span>';
        }
        modal.show();
        return;
    }

    if (statusEl) statusEl.innerText = 'Mengaktifkan kamera...';
    modal.show();

    modalEl.addEventListener('shown.bs.modal', function onShown() {
        modalEl.removeEventListener('shown.bs.modal', onShown);
        startCamera();
    });

    modalEl.addEventListener('hidden.bs.modal', function onHidden() {
        modalEl.removeEventListener('hidden.bs.modal', onHidden);
        stopCamera();
    }, { once: true });
}

function startCamera() {
    const statusEl = document.getElementById('scannerStatus');

    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
        if (statusEl) statusEl.innerHTML = '<span class="text-danger">Browser ini tidak mendukung akses kamera (butuh koneksi HTTPS & browser modern). Silakan ketik manual di bawah.</span>';
        return;
    }

    try {
        _html5QrCode = new Html5Qrcode('scannerView');
        _html5QrCode.start(
            { facingMode: 'environment' },
            {
                fps: 10,
                qrbox: { width: 250, height: 150 }
            },
            function (decodedText) {
                if (statusEl) statusEl.innerText = 'Terbaca: ' + decodedText;
                finishScan(decodedText);
            },
            function () { /* frame tanpa hasil, diabaikan (dipanggil terus-menerus) */ }
        ).then(function () {
            if (statusEl) statusEl.innerText = 'Arahkan kamera ke barcode/QR pada label perangkat.';
        }).catch(function (err) {
            if (statusEl) statusEl.innerHTML = '<span class="text-danger">Tidak bisa mengakses kamera (izin ditolak / kamera dipakai aplikasi lain). Ketik manual di bawah.</span>';
            console.error('Gagal memulai kamera:', err);
        });
    } catch (e) {
        if (statusEl) statusEl.innerHTML = '<span class="text-danger">Kamera tidak didukung di perangkat ini. Ketik manual di bawah.</span>';
        console.error(e);
    }
}

function stopCamera() {
    if (_html5QrCode) {
        _html5QrCode.stop().then(function () {
            _html5QrCode.clear();
            _html5QrCode = null;
        }).catch(function () {
            _html5QrCode = null;
        });
    }
}

function finishScan(text) {
    const modalEl = document.getElementById('modalScanner');
    const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
    const cb = _scannerCallback;
    modal.hide();
    if (cb) cb(text);
}

document.addEventListener('DOMContentLoaded', function () {
    const manualBtn = document.getElementById('scannerManualBtn');
    if (manualBtn) {
        manualBtn.addEventListener('click', function () {
            const val = document.getElementById('scannerManualInput').value.trim();
            if (val) finishScan(val);
        });
    }
});
