document.addEventListener('DOMContentLoaded', function () {
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebarOverlay');
    const btnToggle = document.getElementById('btnToggleSidebar');

    if (btnToggle) {
        btnToggle.addEventListener('click', function () {
            sidebar.classList.toggle('show');
            overlay.classList.toggle('show');
        });
    }
    if (overlay) {
        overlay.addEventListener('click', function () {
            sidebar.classList.remove('show');
            overlay.classList.remove('show');
        });
    }

    // Konfirmasi hapus universal (link): <a class="btn-delete" data-msg="...">
    document.querySelectorAll('a.btn-delete').forEach(function (el) {
        el.addEventListener('click', function (e) {
            e.preventDefault();
            const href = el.getAttribute('href');
            const msg = el.getAttribute('data-msg') || 'Data yang dihapus tidak dapat dikembalikan.';
            Swal.fire({
                title: 'Yakin ingin menghapus?',
                text: msg,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc2626',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Ya, Hapus',
                cancelButtonText: 'Batal'
            }).then(function (result) {
                if (result.isConfirmed) window.location.href = href;
            });
        });
    });

    // Konfirmasi hapus universal (form/submit button): <form class="form-delete" data-msg="...">
    document.querySelectorAll('form.form-delete').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            const msg = form.getAttribute('data-msg') || 'Data yang dihapus tidak dapat dikembalikan.';
            Swal.fire({
                title: 'Yakin ingin menghapus?',
                text: msg,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc2626',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Ya, Hapus',
                cancelButtonText: 'Batal'
            }).then(function (result) {
                if (result.isConfirmed) form.submit();
            });
        });
    });

    // ===== FORMAT PEMISAH RIBUAN UNTUK INPUT UANG =====
    // Berlaku untuk semua input dengan class "money-input", termasuk yang ditambahkan
    // secara dinamis (baris sparepart di form service) berkat event delegation.
    document.addEventListener('input', function (e) {
        if (e.target.classList && e.target.classList.contains('money-input')) {
            formatMoneyInput(e.target);
        }
    });

    // format nilai awal (saat halaman dimuat / mode edit) agar langsung tampil rapi
    document.querySelectorAll('.money-input').forEach(formatMoneyInput);

    // ===== TOMBOL INSTALL PWA =====
    // Tombol disembunyikan secara default (class d-none di HTML), baru dimunculkan
    // kalau browser benar-benar menawarkan opsi install (event beforeinstallprompt).
    // Ini lebih andal daripada mengandalkan banner otomatis Chrome yang sering
    // tidak muncul kalau kriteria "engagement" belum terpenuhi.
    const btnInstall = document.getElementById('btnInstallPWA');
    const menuInstall = document.getElementById('menuInstallPWA');

    window.addEventListener('beforeinstallprompt', function (e) {
        e.preventDefault();
        window.deferredInstallPrompt = e;
        if (menuInstall) menuInstall.classList.remove('d-none');
    });

    if (btnInstall) {
        btnInstall.addEventListener('click', function (e) {
            e.preventDefault();
            if (!window.deferredInstallPrompt) {
                Swal.fire({
                    icon: 'info',
                    title: 'Sudah Terinstal / Belum Bisa',
                    text: 'Aplikasi mungkin sudah terinstal sebelumnya, atau browser Anda belum menawarkan opsi install saat ini. Coba cek menu titik tiga di browser > "Install app" / "Add to Home screen".'
                });
                return;
            }
            window.deferredInstallPrompt.prompt();
            window.deferredInstallPrompt.userChoice.then(function () {
                window.deferredInstallPrompt = null;
                if (menuInstall) menuInstall.classList.add('d-none');
            });
        });
    }

    window.addEventListener('appinstalled', function () {
        if (menuInstall) menuInstall.classList.add('d-none');
    });
});

/**
 * Bersihkan input dari karakter selain angka, lalu format ulang dengan
 * pemisah ribuan (titik). Kursor diletakkan di akhir teks (cukup untuk
 * input angka yang biasanya diketik dari kiri ke kanan tanpa sisipan).
 */
function formatMoneyInput(el) {
    const raw = onlyDigits(el.value);
    el.value = raw === '' ? '' : formatRibuan(raw);
}

/** Buang semua karakter selain digit 0-9 */
function onlyDigits(val) {
    return (val || '').toString().replace(/[^0-9]/g, '');
}

/** Format string digit murni menjadi format ribuan Indonesia, mis. "650000" -> "650.000" */
function formatRibuan(digitStr) {
    return digitStr.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
}

/** Format angka ke Rupiah untuk ditampilkan di JS (input dinamis) */
function formatRupiah(angka) {
    angka = Math.round(parseFloat(angka) || 0);
    return 'Rp ' + angka.toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
}
