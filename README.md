# ServiceKu - Sistem Pencatatan Service Elektronik

**Versi saat ini: v2.9.2** â€” lihat [CHANGELOG.md](CHANGELOG.md) untuk riwayat lengkap perubahan tiap versi. Nomor versi didefinisikan di `version.php` (terpisah dari `config.php` supaya update versi tidak perlu menyentuh file konfigurasi utama), dan tampil otomatis di footer aplikasi & halaman login.

Aplikasi web berbasis **PHP native (PDO) + MySQL + Bootstrap 5** untuk mengelola:
- Transaksi service elektronik (TV, HP, Laptop, Kulkas, dll)
- Stok sparepart (masuk/keluar otomatis saat dipakai service)
- Biaya jasa, diskon, dan garansi service
- Laporan keuangan (pendapatan, HPP, pengeluaran, laba rugi)
- Tampilan responsif (desktop, tablet, mobile)

## 1. Kebutuhan Server
- PHP 8.0+ (ekstensi PDO MySQL aktif)
- MySQL 5.7+ / MariaDB 10.3+
- Web server: Apache/Nginx (atau XAMPP/Laragon untuk lokal)

## 2. Instalasi

1. Extract folder `service-elektronik` ke direktori web server Anda:
   - XAMPP: `htdocs/service-elektronik`
   - Laragon: `www/service-elektronik`
2. Buat database dengan mengimpor file `database.sql`:
   ```
   mysql -u root -p < database.sql
   ```
   atau import lewat phpMyAdmin (buat database baru lalu import file `database.sql`).
3. Edit `config.php`, sesuaikan:
   ```php
   define('DB_HOST', 'localhost');
   define('DB_NAME', 'service_elektronik');
   define('DB_USER', 'root');
   define('DB_PASS', '');
   define('BASE_URL', '/service-elektronik'); // sesuaikan folder/subdomain Anda
   ```
4. Akses aplikasi: `http://localhost/service-elektronik`
5. Login default:
   - **Username:** admin
   - **Password:** admin123
   
   âš ï¸ Segera ganti password admin lewat menu **Ganti Password** (klik nama Anda di pojok kanan atas setelah login).

## 3. Struktur Folder

```
service-elektronik/
â”œâ”€â”€ config.php          # koneksi DB & helper
â”œâ”€â”€ version.php           # nomor versi aplikasi (terpisah dari config.php)
â”œâ”€â”€ manifest.php           # manifest PWA (nama app, ikon, dibuat dinamis)
â”œâ”€â”€ sw.js                  # Service Worker PWA
â”œâ”€â”€ offline.html           # halaman fallback saat tanpa koneksi internet
â”œâ”€â”€ CHANGELOG.md          # riwayat perubahan tiap versi
â”œâ”€â”€ auth.php             # proteksi login
â”œâ”€â”€ database.sql         # skema + data contoh
â”œâ”€â”€ perbaiki_migrasi.sql      # migrasi/upgrade ke skema 1 invoice=banyak perangkat (aman diulang)
â”œâ”€â”€ migrasi_kategori_sparepart.sql  # migrasi kategori sparepart jadi tabel terpisah (aman diulang)
â”œâ”€â”€ migrasi_tte_qrcode.sql    # migrasi kolom verify_token utk fitur Invoice TTE + QR (aman diulang)
â”œâ”€â”€ migrasi_remember_me.sql   # migrasi kolom remember_token utk fitur Ingat Saya (aman diulang)
â”œâ”€â”€ verify.php             # halaman verifikasi publik invoice (diakses via scan QR, tanpa login)
â”œâ”€â”€ index.php             # dashboard
â”œâ”€â”€ auth/                 # login & logout
â”œâ”€â”€ account/               # ganti password akun sendiri
â”œâ”€â”€ customer/              # data pelanggan
â”œâ”€â”€ sparepart/             # stok sparepart (CRUD + mutasi stok + import CSV)
â”œâ”€â”€ kategori/              # CRUD kategori sparepart
â”œâ”€â”€ service/                # transaksi service (CRUD, cetak invoice)
â”œâ”€â”€ report/                 # pengeluaran & laporan keuangan
â”œâ”€â”€ backup/                  # backup & restore database (admin)
â”œâ”€â”€ backups/                  # penyimpanan file .sql hasil backup (diproteksi .htaccess)
â”œâ”€â”€ includes/                # header/footer/layout
â””â”€â”€ assets/                  # css & js
    â””â”€â”€ icons/                # ikon aplikasi PWA (berbagai ukuran)
```

## 4. Alur Kerja Utama

1. **Tambah Pelanggan** (menu Pelanggan) â€” atau langsung dari form transaksi.
2. **Kelola Stok Sparepart** (menu Stok Sparepart) â€” tambah item manual, atur stok masuk/keluar, atau **Import CSV** untuk tambah/update banyak sparepart sekaligus (unduh template CSV yang tersedia di halaman Import).
3. **Buat Transaksi Service Baru**:
   - Pilih pelanggan & isi keluhan perangkat
   - Tambahkan sparepart yang dipakai (stok otomatis berkurang)
   - Isi biaya jasa, diskon (persen/nominal otomatis terhitung), dan masa garansi
   - Update status pembayaran & jumlah dibayar
4. **Cetak Invoice** dari halaman detail transaksi.
5. **Catat Pengeluaran Operasional** (listrik, sewa, gaji, dll) di menu Pengeluaran.
6. **Lihat Laporan Keuangan** â€” filter periode tanggal, lihat laba rugi, export CSV/cetak.

## 5. Login "Ingat Saya" (1 Hari)

Di halaman login ada checkbox **"Ingat saya selama 1 hari"** (tercentang secara default). Kalau dicentang saat login, sesi tetap aktif selama 1 hari meski browser ditutup â€” tidak perlu login ulang tiap buka aplikasi lagi dalam rentang waktu tsb.

- Aman dipakai di perangkat pribadi/toko sendiri. **Uncentang** kalau login dari perangkat bersama/publik.
- Token otomatis dibatalkan saat **Logout** manual atau saat **Ganti Password**.
- Diimplementasikan pakai token terenkripsi tersendiri di database (bukan cuma memperpanjang session PHP), supaya tetap konsisten 1 hari penuh di hosting manapun.

> **Sudah pernah install versi sebelumnya?** Jalankan `migrasi_remember_me.sql` â€” **backup dulu**, aman dijalankan berkali-kali.

## 6. PWA (Install ke HP Seperti Aplikasi Asli)

Aplikasi ini sudah mendukung **PWA (Progressive Web App)** â€” bisa di-install ke homescreen HP/laptop seperti aplikasi native, tanpa lewat Play Store/App Store:

- **Android (Chrome):** buka situs, akan muncul notifikasi/banner "Tambahkan ke Layar Utama" atau lewat menu titik tiga > "Install app" / "Add to Home screen".
- **iPhone (Safari):** buka situs, tap ikon Share (kotak dengan panah ke atas), pilih **"Add to Home Screen"**.
- Setelah diinstal, aplikasi terbuka tanpa address bar browser (tampilan seperti aplikasi asli), dengan ikon & nama toko Anda sendiri (diambil otomatis dari menu Pengaturan).
- Aset statis (CSS/JS/ikon) di-cache supaya loading lebih cepat di kunjungan berikutnya. Karena aplikasi ini berbasis database, **data (transaksi, stok, laporan) tetap butuh koneksi internet** â€” kalau internet mati, akan muncul halaman "Tidak Ada Koneksi" yang rapi (bukan error browser biasa).

> **Wajib HTTPS.** PWA hanya berfungsi di situs HTTPS (kecuali localhost). Situs Anda yang sudah HTTPS otomatis mendukung ini, tidak perlu setup tambahan apa pun.

**File terkait:** `manifest.php` (info aplikasi), `sw.js` (Service Worker, wajib di root domain/folder aplikasi supaya scope-nya benar), `offline.html` (halaman saat tanpa koneksi), `assets/icons/` (ikon aplikasi berbagai ukuran).

## 7. Satu Invoice, Banyak Perangkat

Satu transaksi service (1 invoice) sekarang bisa berisi **banyak perangkat** dari 1 pelanggan sekaligus â€” misalnya pelanggan datang membawa TV dan Laptop bersamaan, cukup 1 invoice, tekan **"Tambah Perangkat"** untuk menambah blok perangkat baru dalam invoice yang sama.

Setiap perangkat punya data sendiri-sendiri:
- Jenis perangkat, merk, nomor seri (scan barcode)
- Keluhan/kerusakan, teknisi, status pengerjaan
- Biaya jasa & sparepart yang dipakai (masing-masing perangkat)
- Tanggal selesai & masa garansi sendiri

Sedangkan yang berlaku untuk keseluruhan invoice: pelanggan, tanggal masuk, diskon, status pembayaran & jumlah dibayar. Total invoice dihitung otomatis dari jumlah semua perangkat di dalamnya.

> **Sudah pernah install versi sebelumnya dengan data sungguhan?** JANGAN import ulang `database.sql` (akan menghapus data lama). Jalankan **`perbaiki_migrasi.sql`** â€” **backup database dulu** (`mysqldump -u root -p service_elektronik > backup.sql`), lalu jalankan file tersebut. Skrip ini otomatis mendeteksi nama foreign key & kondisi tabel Anda saat ini (tidak perlu tebak-tebak manual), **aman dijalankan berkali-kali** meski sebagian migrasi sudah pernah berjalan sebelumnya â€” jadi cocok dipakai baik untuk migrasi pertama kali maupun untuk memperbaiki migrasi yang sempat gagal/macet di tengah jalan. Data pelanggan, sparepart, dan riwayat transaksi lama akan tetap ada, otomatis dikonversi jadi 1 perangkat per invoice lama.

## 8. Invoice + TTE (Tanda Tangan Elektronik & QR Code)

Menu **Cetak Invoice â†’ Invoice + TTE** menghasilkan invoice dengan QR code sebagai tanda tangan elektronik. QR code ini bisa di-scan siapa pun (pelanggan, auditor, dll) untuk membuka **halaman verifikasi publik** (`verify.php`) yang menampilkan ringkasan invoice tersebut langsung dari database â€” tanpa perlu login â€” sebagai bukti bahwa invoice itu tercatat resmi di sistem dan bukan dokumen palsu.

- Tiap invoice punya `verify_token` unik & acak (48 karakter) yang jadi dasar URL verifikasi â€” tidak bisa ditebak-tebak dari nomor invoice biasa.
- Halaman verifikasi (`verify.php`) sengaja dibuat publik (tidak perlu login) karena memang ditujukan untuk pelanggan/pihak luar yang scan QR dari invoice fisik.
- QR code dibuat langsung di browser (client-side) pakai library `qrcode.js`, disimpan lokal di `assets/js/qrcode.min.js` (bukan dari CDN eksternal) â€” supaya tetap jalan walau CDN diblokir jaringan/hosting, dan invoice bisa dicetak tanpa koneksi internet ke pihak ketiga.

> **Sudah pernah install versi sebelumnya?** Jalankan `migrasi_tte_qrcode.sql` â€” **backup dulu**, aman dijalankan berkali-kali. Invoice lama otomatis diberi token verifikasi baru.

## 9. Kategori Sparepart

Menu **Kategori Sparepart** untuk mengelola daftar kategori (TV, Laptop, HP, Kulkas, dll) secara terpusat â€” tambah, edit, hapus. Field "Kategori" di form Tambah/Edit Sparepart sekarang berupa dropdown yang sumbernya dari menu ini (bukan ketik bebas lagi), supaya penamaan kategori konsisten dan bisa difilter di daftar sparepart.

Menghapus kategori yang masih dipakai sparepart **tidak akan menghapus sparepart-nya** â€” sparepart tsb otomatis jadi "Tanpa Kategori", akan diberi peringatan dulu sebelum konfirmasi hapus.

> **Sudah pernah install versi sebelumnya?** Jalankan `migrasi_kategori_sparepart.sql` â€” **backup dulu**, aman dijalankan berkali-kali. Kategori yang sebelumnya berupa teks bebas akan otomatis dipindah jadi data master di tabel kategori baru, dan sparepart lama otomatis tertaut ke kategori yang sesuai.

## 10. Import CSV Sparepart

Menu **Stok Sparepart â†’ Import CSV** memungkinkan tambah/update banyak sparepart sekaligus dari file `.csv` (delimiter koma atau titik koma, otomatis terdeteksi).

Kolom yang dikenali (baris header wajib ada, urutan bebas):
`kode, nama, kategori, satuan, stok, stok_minimum, harga_beli, harga_jual`

- Kolom `kode` dan `nama` **wajib** diisi; baris lain opsional.
- Kolom `kategori` diisi **nama teks** kategori â€” kalau kategorinya belum ada di menu Kategori Sparepart, otomatis dibuatkan baru.
- Jika `kode` **sudah ada** di database â†’ data diperbarui (update), dan selisih stok otomatis tercatat sebagai mutasi stok (audit trail) di riwayat sparepart tersebut.
- Jika `kode` **belum ada** â†’ sparepart baru ditambahkan.
- Unduh contoh template langsung dari tombol "Unduh Template CSV" di halaman import.

## 11. Riwayat Service

Menu **Riwayat Service** untuk mencari histori servis pelanggan lama â€” cari berdasarkan nama, telepon, invoice, jenis perangkat, atau **nomor seri (bisa scan barcode via kamera)**. Menampilkan:
- Semua transaksi service milik pelanggan tsb (total kunjungan & total nilai transaksi)
- Status garansi tiap servis: **Aktif** (masih berlaku, tampil tanggal berakhirnya) atau **Habis**

Berguna saat pelanggan datang lagi dengan keluhan yang sama untuk cek apakah masih bisa klaim garansi. Bisa juga diakses langsung dari ikon jam di halaman **Pelanggan** untuk melihat riwayat satu pelanggan spesifik.

### Scan Nomor Seri / Barcode

Di halaman **Riwayat Service** dan saat **Tambah/Edit Transaksi Service**, tersedia tombol scan (ikon barcode) yang membuka kamera HP/laptop untuk membaca barcode/QR pada stiker nomor seri perangkat. Hasil scan otomatis mengisi kolom pencarian/form. Fitur pakai library open-source [html5-qrcode](https://github.com/mebjas/html5-QRCode), butuh **HTTPS** aktif di domain Anda (browser mewajibkan koneksi aman untuk akses kamera) â€” kalau tidak ada kamera atau gagal akses, tetap bisa isi nomor seri secara manual lewat kolom yang tersedia di modal scanner.

> **Sudah pernah install versi sebelumnya?** Jalankan SQL migrasi berikut agar kolom nomor seri tersedia:
> ```sql
> ALTER TABLE services ADD COLUMN nomor_seri VARCHAR(100) DEFAULT NULL AFTER merk;
> CREATE INDEX idx_services_nomor_seri ON services(nomor_seri);
> ```

## 12. Pengaturan Tempat Service

Menu **Pengaturan** (khusus login dengan role **admin**) memungkinkan mengubah:
- Nama tempat service, alamat, telepon, WhatsApp, email, jam operasional
- Logo (tampil di sidebar, halaman login, dan invoice cetak)
- Catatan kaki invoice (teks ucapan terima kasih/syarat garansi di bagian bawah invoice)

Data ini otomatis dipakai di seluruh aplikasi (judul halaman, sidebar, invoice cetak, halaman login) â€” tidak perlu edit kode.

> **Sudah pernah install versi sebelumnya?** Jalankan SQL migrasi berikut agar tabel `settings` tersedia di database yang sudah ada (tidak perlu import ulang `database.sql`):
> ```sql
> CREATE TABLE IF NOT EXISTS settings (
>     id INT PRIMARY KEY DEFAULT 1,
>     nama_usaha VARCHAR(150) NOT NULL DEFAULT 'ServiceKu Elektronik',
>     alamat TEXT DEFAULT NULL,
>     telepon VARCHAR(30) DEFAULT NULL,
>     whatsapp VARCHAR(30) DEFAULT NULL,
>     email VARCHAR(100) DEFAULT NULL,
>     jam_operasional VARCHAR(150) DEFAULT NULL,
>     catatan_invoice TEXT DEFAULT NULL,
>     logo VARCHAR(255) DEFAULT NULL,
>     updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
> ) ENGINE=InnoDB;
> INSERT IGNORE INTO settings (id, nama_usaha) VALUES (1, 'ServiceKu Elektronik');
> ```

## 13. Backup & Restore Database

Menu **Backup & Restore** (khusus role **admin**) untuk mengamankan data:

- **Backup** â€” membuat file `.sql` berisi seluruh struktur & data database, dibuat murni pakai PHP (PDO), **tidak butuh command `mysqldump`** sehingga tetap jalan di shared hosting yang mematikan `shell_exec`/`exec`. Nama file otomatis pakai tanggal & jam, contoh: `backup_service_elektronik_20260819_143205.sql`. File tersimpan di server (folder `backups/`, diproteksi `.htaccess` supaya tidak bisa diakses langsung lewat URL) dan bisa diunduh kapan saja lewat menu ini.
- **Restore** â€” upload file `.sql` hasil backup untuk mengembalikan/menimpa database. **Ini tindakan destruktif** (menghapus seluruh data saat ini), makanya wajib ketik kalimat konfirmasi dulu sebelum tombol restore aktif, plus ada dialog konfirmasi terakhir.

âš ï¸ **Catatan penting soal restore:** Perintah `CREATE TABLE`/`DROP TABLE` di MySQL otomatis ter-commit sendiri (tidak bisa "dibatalkan tengah jalan" seperti data biasa), jadi proses restore tidak 100% bisa di-rollback kalau gagal di tengah. **Selalu buat backup terbaru dulu sebelum melakukan restore**, dan pastikan file yang diupload memang backup yang valid dari menu ini.

Ukuran file backup yang bisa diupload untuk restore dibatasi oleh setting `upload_max_filesize` & `post_max_size` di `php.ini` server Anda â€” kalau database sudah besar dan restore gagal karena ukuran file, naikkan kedua setting tsb.

## 14. Format Input Uang (Pemisah Ribuan)

Semua kolom input nominal uang (biaya jasa, diskon, jumlah dibayar, harga beli/jual sparepart, pengeluaran operasional) otomatis:
- Hanya menerima angka (karakter lain diabaikan saat mengetik)
- Terformat pemisah ribuan secara live saat mengetik, contoh: ketik `650000` langsung tampil `650.000`
- Muncul keyboard angka di HP (mode numerik) untuk mempermudah pengisian

Invoice cetak & seluruh tampilan nominal di aplikasi sudah otomatis memakai format Rupiah dengan pemisah ribuan (`Rp 650.000`) sejak awal.

## 15. SweetAlert2

Semua notifikasi (berhasil/gagal simpan, dsb.) dan konfirmasi hapus data kini menggunakan **SweetAlert2** (bukan alert/confirm bawaan browser) untuk tampilan yang lebih modern dan konsisten di semua modul.

## 16. Catatan Teknis

- Stok sparepart otomatis berkurang saat transaksi service disimpan, dan otomatis dikembalikan jika transaksi diedit/dihapus.
- HPP (Harga Pokok Penjualan) sparepart dihitung dari `harga_beli` pada saat laporan dibuat, dikalikan qty terjual dalam periode.
- Laba Bersih = Total Pendapatan âˆ’ HPP Sparepart âˆ’ Pengeluaran Operasional.
- Semua harga disimpan sebagai DECIMAL(15,2) agar akurat untuk perhitungan uang.
- Gunakan HTTPS di production, dan pertimbangkan menambahkan CSRF token bila akan digunakan multi-user secara luas.
