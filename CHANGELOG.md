# Changelog

Semua perubahan penting pada aplikasi ServiceKu dicatat di sini.

---

## [2.9.2] - Pemisahan Sesi dan Data Login
### Diperbaiki
- Cookie sesi PHP diberi nama dan path khusus ServiceKu agar sesi tidak berbagi dengan aplikasi lain pada host yang sama.
- Form login menggunakan grup autocomplete khusus ServiceKu agar pengelola password dapat membedakan kredensial aplikasi ini.

## [2.9.1] - Perbaikan HTTP 500 pada Fitur Ingat Saya
### Diperbaiki
- Bug kritis: kalau file kode fitur "Ingat Saya" ter-upload duluan sebelum migrasi database (`migrasi_remember_me.sql`) berhasil dijalankan, seluruh aplikasi jadi HTTP 500 di semua halaman — karena query ke kolom `remember_token`/`remember_expires` yang belum ada dilempar sebagai fatal error tak tertangani.
- Semua fungsi terkait (`create_remember_token`, `clear_remember_token`, `try_remember_login`) sekarang membungkus query database dengan `try/catch` — kalau migrasi belum/gagal dijalankan, fitur "Ingat Saya" otomatis nonaktif diam-diam (login manual tetap berfungsi normal), bukan bikin seluruh aplikasi down.

## [2.9.0] - Fitur "Ingat Saya" (Remember Login 1 Hari)
### Ditambahkan
- Checkbox **"Ingat saya selama 1 hari"** di halaman login (tercentang secara default) — kalau dicentang, login tetap bertahan 1 hari meski browser ditutup, tanpa perlu masukkan username/password lagi.
- Diimplementasikan dengan token terpisah (bukan sekadar memperpanjang session PHP biasa) — token acak disimpan ter-hash di database (kolom baru `remember_token`, `remember_expires` di tabel `users`), dipasangkan dengan cookie aman (`HttpOnly`, `SameSite=Lax`, otomatis `Secure` kalau situs HTTPS). Pendekatan ini jauh lebih andal dibanding cuma memperpanjang `session.cookie_lifetime`, karena tidak bergantung pengaturan *session garbage collection* di hosting yang sering menghapus data session lebih cepat dari yang diharapkan.
- Token otomatis dirotasi (diganti baru) setiap kali dipakai untuk auto-login, supaya token lama tidak bisa dipakai ulang kalau ada yang mencurinya.
- Token otomatis dibatalkan saat logout manual, dan saat ganti password (demi keamanan, kalau-kalau perangkat lama hilang/dipinjam orang lain).
### Migrasi
- `migrasi_remember_me.sql` — aman dijalankan berkali-kali, mengikuti pola migrasi lain di aplikasi ini.

## [2.8.4] - Perbaikan Margin Struk 80mm
### Diperbaiki
- Bug: margin kiri dan kanan struk 80mm tidak sama — disebabkan metode lama yang meratakan kolom dengan menghitung manual jumlah karakter spasi (gaya ASCII art), yang meleset karena lebar karakter font sebenarnya di browser berbeda dari perkiraan.
- Struk sekarang dibangun ulang total pakai CSS flexbox untuk semua baris berkolom (label kiri, nilai kanan) — menjamin margin kiri & kanan selalu presisi sama persis, tidak bergantung tebak-tebakan lebar font.

## [2.8.3] - Audit Ulang CRUD Pelanggan + Cek Duplikasi Telepon
### Diverifikasi
- Audit menyeluruh modul Pelanggan atas permintaan pengguna: dikonfirmasi CRUD (tambah/lihat/cari/edit/hapus), konfirmasi hapus SweetAlert, dan proteksi foreign key (v2.8.1) beserta perbaikan bug modal (v2.8.2) semuanya masih berfungsi dengan benar — tidak ditemukan regresi.
### Ditambahkan
- Peringatan otomatis (bukan blokir) saat menyimpan pelanggan baru/edit kalau nomor telepon yang sama ternyata sudah terdaftar atas nama pelanggan lain — membantu mencegah data ganda tanpa disadari.

## [2.8.2] - Perbaikan Bug Kecil Modal Edit Pelanggan & Kategori
### Diperbaiki
- Bug: kalau alamat pelanggan kosong (`NULL`), tombol Edit menampilkan teks "null" secara harfiah di kolom alamat alih-alih kosong (kesalahan umum JavaScript saat assign `null` ke field teks).
- Bug: nama pelanggan/kategori yang mengandung tanda kutip satu (mis. "O'Brien", "D'Angelo") bisa merusak tombol Edit karena keluar dari atribut HTML `onclick`. Sekarang `json_encode()` di kedua halaman tsb pakai flag `JSON_HEX_APOS` supaya aman.

## [2.8.1] - CRUD Lengkap pada Pelanggan
### Ditambahkan
- Tombol **Hapus** pelanggan (sebelumnya cuma bisa tambah/edit) — dengan konfirmasi SweetAlert.
- Pelanggan yang masih punya riwayat transaksi service tidak bisa dihapus (dicegah otomatis oleh foreign key), muncul pesan jelas kalau ini terjadi — supaya data transaksi lama tidak pernah hilang secara tidak sengaja.
### Diperbaiki
- Form tambah/edit pelanggan sebelumnya gagal diam-diam kalau nama/telepon kosong (tidak ada pesan error). Sekarang muncul pesan jelas.

## [2.8.0] - Cetak Struk 80mm (Printer Thermal)
### Ditambahkan
- Menu **Struk 80mm** di dropdown "Cetak Invoice" pada halaman detail transaksi — layout khusus untuk printer kasir thermal (bukan invoice A4), menampilkan semua perangkat & sparepart dalam 1 invoice secara ringkas, rata kiri-kanan seperti struk kasir pada umumnya.
- Otomatis menangani teks yang kepanjangan (nama sparepart, dll) dengan turun ke baris baru tanpa merusak perataan kolom.
### Catatan Teknis
- Butuh extension PHP `mbstring` (kemungkinan besar sudah aktif di hosting Anda — fitur Riwayat Service juga sudah memakainya sejak awal).
- Ukuran kertas diatur otomatis lewat CSS `@page { size: 80mm auto; }` saat mencetak — pastikan driver printer thermal Anda diatur ke ukuran kertas 80mm juga di pengaturan printer OS/browser.

## [2.7.1] - Perbaikan Deprecation Warning & Fallback QR Code
### Diperbaiki
- Bug: fungsi `get_settings()` bisa mengembalikan nilai `NULL` untuk field yang belum diisi (alamat, telepon, whatsapp, email, jam operasional, catatan invoice), padahal banyak tempat langsung memanggil `htmlspecialchars()` tanpa pengaman. Di PHP 8.1+ ini memicu "Deprecated: Passing null to parameter" yang bisa merusak output `manifest.php` jadi JSON tidak valid (menyebabkan PWA gagal terdeteksi installable). Sekarang semua field string dari `get_settings()` dijamin tidak pernah `NULL`.
- Invoice + TTE: kalau library QR code gagal dimuat (mis. file belum ter-upload), sekarang tampil link verifikasi sebagai teks dengan peringatan jelas, bukan kotak kosong.
- Tambah `<meta name="viewport">` yang sebelumnya belum ada di ketiga halaman cetak invoice (Detail/Ringkas/TTE), supaya tampilan pas di layar HP.
- Tambah meta tag standar `mobile-web-app-capable` mendampingi `apple-mobile-web-app-capable` yang sudah ada.

## [2.7.0] - Ganti Password
### Ditambahkan
- Menu **Ganti Password** (`account/password.php`) — bisa diakses semua user yang login (admin/kasir/teknisi) untuk mengubah password akun mereka sendiri. Wajib verifikasi password lama dulu, password baru minimal 6 karakter, dan tidak boleh sama dengan password lama.
- Link "Ganti Password" ditambahkan di dropdown menu user (pojok kanan atas, klik nama Anda).
### Catatan Keamanan
- Ini fitur yang tepat untuk mengganti password default `admin123` yang disebutkan di README — sebelumnya harus lewat query manual ke database, sekarang cukup lewat menu ini.

## [2.6.2] - Perbaikan Manifest & Invoice di Mode PWA
### Diperbaiki
- Manifest: pisahkan `purpose` ikon "any maskable" jadi 2 entri terpisah (`any` dan `maskable`) sesuai rekomendasi terbaru, dan tambah field `id` — mengatasi peringatan "deprecated" di Chrome DevTools.
- Invoice (Detail/Ringkas/TTE) tidak lagi dibuka lewat `target="_blank"` (tab baru) — sebelumnya ini bisa menyebabkan invoice tidak muncul saat aplikasi dijalankan dalam mode PWA terinstal (standalone), karena tab/jendela baru bisa kehilangan sesi login. Sekarang dibuka di jendela yang sama, dengan tombol "Kembali" ke halaman detail transaksi.

## [2.6.1] - Tombol Install PWA Manual
### Ditambahkan
- Tombol **"Install Aplikasi"** eksplisit di sidebar (setelah login) dan di halaman login — muncul otomatis begitu browser mendeteksi aplikasi bisa diinstal (event `beforeinstallprompt`), tidak perlu menunggu banner otomatis Chrome yang sering tidak muncul karena kriteria "engagement" belum terpenuhi.
### Catatan
- Kalau tombol ini tidak pernah muncul, itu tandanya browser mendeteksi ada syarat teknis PWA yang belum terpenuhi (manifest/ikon gagal dimuat, Service Worker gagal aktif, dll) — cek lewat Chrome DevTools > Application > Manifest untuk diagnosis pasti.

## [2.6.0] - PWA (Progressive Web App)
### Ditambahkan
- Aplikasi bisa di-install ke homescreen HP/laptop seperti aplikasi native (Android via Chrome, iPhone via Safari "Add to Home Screen").
- Service Worker (`sw.js`) — cache aset statis (CSS/JS/ikon) untuk loading lebih cepat, dan halaman `offline.html` yang rapi saat tanpa koneksi internet.
- `manifest.php` — manifest PWA dibuat dinamis, nama aplikasi otomatis ambil dari Pengaturan.
- Ikon aplikasi baru di `assets/icons/` (berbagai ukuran, termasuk untuk iOS).
### Catatan
- Wajib HTTPS supaya PWA berfungsi (situs yang sudah HTTPS tidak perlu setup tambahan).
- Data (transaksi/stok/laporan) tetap butuh koneksi internet karena aplikasi berbasis database — PWA ini mempercepat loading & memperbaiki pengalaman saat koneksi terputus, bukan membuat aplikasi bekerja penuh offline.

## [2.5.2] - Pemisahan Nomor Versi
### Diubah
- `define('APP_VERSION', ...)` dipindah dari `config.php` ke file baru `version.php`, supaya update nomor versi ke depannya tidak perlu menyentuh file konfigurasi utama (DB, BASE_URL, dll).

## [2.5.1] - Invoice TTE pakai file lokal
### Diubah
- Library `qrcode.js` untuk fitur Invoice TTE dipindah dari CDN eksternal ke file lokal (`assets/js/qrcode.min.js`), supaya tetap bisa dipakai walau CDN diblokir jaringan/hosting atau saat offline.

## [2.5.0] - Invoice TTE (Tanda Tangan Elektronik) + QR Code
### Ditambahkan
- Kolom `verify_token` (token acak unik 48 karakter) di tabel `services` untuk setiap invoice.
- Halaman publik `verify.php` — bisa diakses siapa saja tanpa login, menampilkan ringkasan invoice sebagai bukti keaslian dokumen.
- Invoice versi baru: **Invoice + TTE** (`service/print_tte.php`) — QR code menggantikan tanda tangan manual, mengarah ke halaman verifikasi.
- Migrasi: `migrasi_tte_qrcode.sql`.

## [2.4.0] - Backup & Restore Database
### Ditambahkan
- Menu **Backup & Restore** (khusus admin) — backup dibuat murni pakai PHP/PDO (tanpa `mysqldump`), nama file otomatis pakai tanggal & jam.
- Restore database dari file `.sql` yang diupload, dengan konfirmasi berlapis (ketik ulang teks + dialog SweetAlert) karena tindakan destruktif.
- Proteksi folder `backups/` via `.htaccess` (kompatibel Apache 2.2 & 2.4+) supaya file backup tidak bisa diakses langsung lewat URL.
### Diperbaiki
- Penanganan folder `backups/` yang gagal dibuat/tidak writable di hosting — sekarang menampilkan pesan error jelas, bukan crash (HTTP 500).

## [2.3.0] - Kategori Sparepart
### Ditambahkan
- Menu **Kategori Sparepart** — CRUD kategori sparepart (sebelumnya kolom teks bebas, sekarang tabel master tersendiri `kategori_sparepart`).
- Field kategori di form sparepart jadi dropdown, bisa difilter di daftar sparepart.
- Import CSV sparepart otomatis membuat kategori baru kalau nama kategori di file belum ada.
- Migrasi: `migrasi_kategori_sparepart.sql`.

## [2.2.0] - Invoice Ringkas
### Ditambahkan
- Invoice versi ringkas (`service/print_ringkas.php`) — rekapan singkat: nama perangkat, no. seri, subtotal per perangkat, dan total keseluruhan.

## [2.1.1] - Perbaikan Harga Satuan & Watermark
### Diperbaiki
- Bug: harga satuan sparepart tidak ikut berubah saat sparepart diganti di baris item transaksi (kondisi pengecekan yang salah di JS).
- Watermark "LUNAS" di invoice sebelumnya tertutup background tabel (z-index salah) — sekarang tampil di atas dengan warna transparan.

## [2.1.0] - Watermark Lunas
### Ditambahkan
- Watermark "LUNAS" otomatis muncul di invoice cetak kalau status pembayaran sudah lunas.

## [2.0.0] - Satu Invoice, Banyak Perangkat (Perubahan Struktural Besar)
### Diubah
- Restrukturisasi database: 1 invoice sekarang bisa berisi banyak perangkat (tabel baru `service_devices`), sebelumnya 1 invoice = 1 perangkat.
- Semua modul terkait (form transaksi, daftar, detail, cetak invoice, riwayat, laporan keuangan) disesuaikan dengan skema baru.
### Migrasi
- `perbaiki_migrasi.sql` — migrasi idempotent (aman dijalankan berkali-kali), otomatis mendeteksi kondisi database & mendeteksi nama foreign key secara dinamis.
- `migrasi_multi_perangkat.sql` — versi awal migrasi (sudah tidak dipakai lagi, dialihkan ke `perbaiki_migrasi.sql`).

## [1.6.0] - Nomor Seri & Scan Barcode
### Ditambahkan
- Kolom nomor seri/IMEI pada transaksi service.
- Fitur scan barcode/QR pakai kamera (library `html5-qrcode`) untuk mengisi nomor seri & mencari riwayat service.

## [1.5.0] - Format Ribuan pada Input Uang
### Ditambahkan
- Semua kolom input uang (biaya jasa, diskon, harga beli/jual, pengeluaran) otomatis berformat pemisah ribuan saat mengetik, dengan keyboard angka di HP.
### Diperbaiki
- Bug kritikal: subtotal sparepart terhitung 100x lipat akibat regex parsing angka yang salah menghapus titik desimal.

## [1.4.0] - Riwayat Service
### Ditambahkan
- Menu **Riwayat Service** — cari histori servis pelanggan berdasarkan nama/telepon/invoice/perangkat, lengkap dengan status garansi (aktif/habis).

## [1.3.0] - Pengaturan Tempat Service
### Ditambahkan
- Menu **Pengaturan** (khusus admin) — nama usaha, alamat, kontak, jam operasional, logo, catatan invoice. Dipakai otomatis di seluruh aplikasi (judul halaman, invoice, halaman login).

## [1.2.0] - SweetAlert2 & Import CSV Sparepart
### Ditambahkan
- SweetAlert2 menggantikan notifikasi/konfirmasi bawaan browser di seluruh aplikasi.
- Import CSV untuk tambah/update sparepart secara massal, dengan pencatatan mutasi stok otomatis.

## [1.0.0] - Rilis Awal
### Ditambahkan
- Pencatatan transaksi service elektronik (data pelanggan, perangkat, kerusakan, teknisi, status).
- Manajemen stok sparepart dengan riwayat mutasi.
- Biaya jasa, diskon (persen/nominal), dan garansi service.
- Laporan keuangan: pendapatan, HPP sparepart, pengeluaran operasional, laba rugi, grafik, export CSV.
- Cetak invoice.
- Tampilan responsif (desktop, tablet, mobile).
