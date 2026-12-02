# Panduan hosting: Rumahweb paket termurah + domain .my.id

Panduan ini memindahkan website dari Laragon ke hosting, lengkap dengan isi aslimu (project, sertifikat, foto, CV).
Contoh domain di bawah: `zuliandwisaputra.my.id` (ganti dengan domain yang kamu beli).

Perkiraan biaya tahun pertama: sekitar Rp200.000–250.000 (hosting termurah 12 bulan + domain .my.id).
Harga bisa berubah dan harga perpanjangan biasanya lebih mahal, jadi cek di rumahweb.com sebelum membayar.

---

## A. Beli hosting dan domain

1. Buka **rumahweb.com** → menu **Hosting** → pilih paket **paling murah** yang memakai **cPanel**.
   Pastikan tertulis: PHP 8.3 atau lebih baru, MySQL, dan SSL gratis.
2. Pilih durasi **12 bulan** (harga promo biasanya berlaku untuk pembayaran tahunan).
3. Di bagian domain pilih **Daftar domain baru**, ketik namanya (misalnya `zuliandwisaputra`), lalu pilih **.my.id**.
4. Isi data diri **sesuai KTP**. Domain .id dikelola PANDI dan datanya harus benar.
5. Bayar (virtual account, QRIS, atau e-wallet).
6. Buka email: akan ada **email aktivasi hosting** (alamat cPanel, username, password) dan mungkin
   **email verifikasi domain**. Ikuti verifikasinya kalau diminta. Simpan data login, jangan dibagikan.
7. Domain baru bisa butuh beberapa jam (paling lama sekitar 24 jam) sampai bisa dibuka.

## B. Siapkan file di laptop (Laragon)

1. Ambil kode terbaru: buka Terminal Laragon, masuk ke `C:\laragon\www\portofolio`, lalu jalankan `git pull`.
2. **Ekspor database berisi data aslimu** lewat HeidiSQL:
   klik kanan database `portofolio` → **Export database as SQL**, lalu atur:
   - **Database(s)**: hilangkan centang *Drop* dan *Create*
   - **Table(s)**: centang *Drop* dan *Create*
   - **Data**: pilih *Insert*
   - **Output**: *Single .sql file* → simpan sebagai `portofolio-export.sql` di Desktop → klik **Export**

   Jangan pakai `database/portofolio.sql`: itu hanya data contoh dan akan menimpa isi aslimu.
3. **Kompres website**: buka folder `C:\laragon\www\portofolio`, pilih semua isinya **kecuali** folder `.git` dan
   `.claude`, klik kanan → **Kirim ke** → **Folder terkompresi (zip)** → beri nama `website.zip`.
   Pastikan folder `uploads` ikut terpilih (isinya foto dan CV yang sudah kamu unggah).

## C. Atur cPanel

1. Login ke **cPanel** (alamat dan akunnya ada di email aktivasi, atau lewat area member Rumahweb).
2. **Versi PHP**: buka **Select PHP Version** (atau **MultiPHP Manager**) → pilih **8.3** atau lebih baru →
   **Set as current**. Di tab **Extensions** pastikan tercentang: `pdo_mysql`, `mbstring`, `gd`, `iconv`,
   `fileinfo` (dan `exif` kalau ada). Simpan.
3. **Database**: buka **MySQL Database Wizard**:
   - nama database: `portofolio` → hasilnya misalnya `namauser_portofolio`
   - user: `web` → hasilnya misalnya `namauser_web`; buat password kuat (tombol *Password Generator*) dan **catat**
   - hak akses: centang **ALL PRIVILEGES** → selesai
4. **Impor data**: buka **phpMyAdmin** → klik database `namauser_portofolio` → tab **Import** →
   pilih `portofolio-export.sql` → **Import/Go**. Harus muncul pesan berhasil dan 10 tabel.

## D. Unggah website

1. Buka **File Manager** → masuk ke folder **public_html**.
   Klik **Settings** (kanan atas) → centang **Show Hidden Files** supaya file `.htaccess` terlihat.
2. Hapus file bawaan hosting kalau ada (misalnya `default.html` atau `index.html`). Folder `cgi-bin` biarkan.
3. **Upload** `website.zip` → kembali ke `public_html` → klik kanan `website.zip` → **Extract** → ke `/public_html`.
4. Pastikan `index.php`, `.htaccess`, `admin`, `assets`, `uploads`, dan lainnya **langsung di dalam `public_html`**,
   bukan di `public_html/portofolio/`. Kalau masuk subfolder: buka subfolder itu → **Select All** → **Move** ke `/public_html`.
5. Hapus `website.zip`.
6. **Pengaturan database**: buka `config/database.php` → klik kanan → **Edit**, lalu isi:
   ```php
   'host'     => 'localhost',
   'port'     => 3306,
   'name'     => 'namauser_portofolio',
   'user'     => 'namauser_web',
   'password' => 'password-yang-kamu-catat',
   'charset'  => 'utf8mb4',
   ```
   Simpan. (Kalau file ini tidak ada, salin `config/database.example.php` lalu ganti namanya jadi `database.php`.)
7. Izin folder `uploads` dan isinya: **755** (biasanya sudah otomatis).

Tidak perlu mengubah `config/app.php`. Website otomatis tahu sedang berjalan di hosting:
pesan error disembunyikan dari pengunjung dan alamat website dideteksi sendiri.

## E. Coba buka

- `http://zuliandwisaputra.my.id` → beranda tampil, foto hero dan isi sama seperti di Laragon.
- Coba `/id/projects`, detail project, dan versi Inggris `/en/`.
- Buka `/admin/` → login dengan **username dan password yang sama seperti di Laragon** (karena databasenya disalin).
- Uji unggah gambar (misalnya ganti foto lomba) → harus berhasil.
- Kirim pesan dari form **Kontak** → pesan muncul di menu **Pesan**.
- Bagian rahasia harus tertutup (keduanya harus menampilkan halaman 404):
  `/config/database.php` dan `/database/portofolio.sql`.

## F. Pasang HTTPS (gembok)

1. cPanel → **SSL/TLS Status** → centang domainmu → **Run AutoSSL**. Tunggu sampai berstatus hijau
   (bisa beberapa menit sampai beberapa jam setelah domain aktif).
2. Buka `https://zuliandwisaputra.my.id` → harus ada ikon gembok.
3. Setelah gembok muncul, **paksa HTTPS**: File Manager → `.htaccess` → **Edit** → hapus tanda `#`
   di depan dua baris ini, lalu simpan:
   ```
   RewriteCond %{HTTPS} !=on
   RewriteRule ^ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]
   ```
   Sekarang alamat `http://` otomatis pindah ke `https://`.
   Kalau website jadi error *"terlalu banyak pengalihan"*, beri tanda `#` lagi di dua baris itu.

## G. Setelah online

- Ganti password admin dengan yang kuat lewat **Admin → Ganti password**.
- Mengubah isi website (project, sertifikat, foto) cukup lewat `/admin/`, tidak perlu unggah ulang.
- Kalau nanti ada perubahan kode: unggah hanya file yang berubah.
  **Jangan menimpa** `config/database.php` dan folder `uploads` di hosting.

## Masalah yang sering muncul

| Gejala | Penyebab & cara mengatasi |
|---|---|
| Muncul halaman bawaan hosting atau "Index of /" | File belum ada langsung di `public_html`, atau file bawaan hosting belum dihapus (langkah D) |
| Error 500 | Versi PHP di bawah 8.3 (langkah C.2). Lihat pesan lengkapnya di file `error_log` di `public_html` |
| "Terjadi kesalahan di server" di semua halaman | Biasanya isi `config/database.php` salah. Nama database dan user memakai awalan user cPanel |
| Domain belum bisa dibuka | Domain belum aktif/terverifikasi, atau DNS masih menyebar (tunggu sampai 24 jam) |
| Unggah gambar gagal | Ekstensi `gd` belum aktif (langkah C.2) |
| Alamat `/id/` tidak ditemukan | File `.htaccess` tidak ikut terunggah (aktifkan *Show Hidden Files*, cek ada di `public_html`) |
