# ClassGallery 

Galeri foto kegiatan kelas berbasis **PHP native + MySQL/MariaDB (XAMPP)**. Foto disimpan dalam album dan diproses otomatis (resize, watermark, kompresi JPEG) memakai **PHP GD**.


## 1. Alur Sistem

Login → Pilih/Buat Album → Upload Foto → Validasi → Putar EXIF → Crop (opsional) → Resize (maks 1920 px) → Watermark → Kompresi JPEG → Simpan → Tampil di Album

Jika hasil kompresi lebih besar dari file asli, file asli dipakai.

## 2. Fitur

**Pengolahan gambar**
- Upload banyak foto dengan pratinjau; pilihan kualitas kompresi 50–95
- Crop 1:1 / 4:3 / 3:4 / 16:9 dengan posisi fokus
- Watermark teks (font bawaan GD, karakter ASCII)
- Thumbnail 400 px; salinan asli disimpan di `uploads/originals/`

**Album dan foto**
- Bandingkan sebelum/sesudah (`compare.php`)
- Statistik penghematan total dan grafik per album
- Unduh album sebagai ZIP, slideshow layar penuh, lightbox (tombol, panah, swipe)
- Keterangan foto yang bisa diedit, pagination 12 item per halaman

**Sosial**
- Like, komentar, favorit, tag orang, halaman Populer
- Album kolaborasi (kolaborator boleh upload) dan feed aktivitas
- Tema scrapbook dengan animasi kecil (mengikuti pengaturan "kurangi gerakan")

**Akun dan keamanan**
- Password hash, CSRF, prepared statement, validasi isi file, pembatasan login (5x gagal per email+IP atau 20x per IP dalam 15 menit)
- Role admin, edit profil, ganti password, lupa password dengan kode pemulihan
- Folder `uploads/`, `config/`, `includes/`, `database/` diblokir `.htaccess`; gambar hanya lewat `image.php` untuk pengguna login

## 3. Hak Akses

| Aksi | Pemilik album | Admin | Pengguna lain |
|---|:---:|:---:|:---:|
| Lihat, bandingkan, unduh, like, favorit, komentar | ✔ | ✔ | ✔ |
| Edit album, sampul, kelola kolaborator | ✔ | ✘ | ✘ |
| Upload foto | ✔ | ✘ | kolaborator saja |
| Edit keterangan dan tag | ✔ | ✘ | pengunggah foto itu |
| Hapus foto | ✔ | ✔ | pengunggah foto itu |
| Hapus album | ✔ | ✔ | ✘ |

Pendaftar **pertama** otomatis menjadi admin. Untuk menjadikan akun lain admin: phpMyAdmin → tabel `users` → ubah kolom `role` menjadi `admin`.

### Lupa password

1. **Mandiri**: klik *Lupa password?* di halaman login, isi email, kode pemulihan (`XXXX-XXXX-XXXX`), dan password baru. Kode tampil sekali saat registrasi, dan diganti baru setiap kali dipakai. Akun lama bisa membuatnya di *Profil → Kode Pemulihan*.
2. **Lewat admin**: menu *Pengguna → Reset Password*, lalu pengguna menggantinya di *Profil*.
3. **Admin sendiri yang lupa**: jalankan SQL berikut di phpMyAdmin (ganti emailnya), lalu login dengan `Reset12345` dan segera ganti password.

```sql
UPDATE users SET password = '$2y$10$abcdefghijklmnopqrstuuN4o.wwB/HU2NIpk3Z4IDGgxzMEgaMFK' WHERE email = 'emailanda@kelas.test';
DELETE FROM login_attempts;
```

Tidak ada reset lewat email karena XAMPP lokal tidak mengirim email.

## 4. Instalasi (XAMPP, Windows)

1. Jalankan XAMPP sebagai administrator, lalu **Start Apache** dan **Start MySQL**.
2. Di `php.ini`, hapus tanda `;` pada `extension=gd`, `fileinfo`, `exif`, dan `zip`. Restart Apache.
3. Ekstrak folder `classgallery` ke `C:\xampp\htdocs\`.
4. Database (`http://localhost/phpmyadmin`):
   - **Baru**: Import `database/classgallery.sql`.
   - **Upgrade**: di database `classgallery`, jalankan `update_v2.sql`, `update_v3.sql`, `update_v4.sql` yang belum pernah dijalankan. Data lama aman, tetapi foto lama tidak punya salinan asli sehingga tombol Bandingkan tidak muncul.
5. Buka `http://localhost/classgallery/`.

Jika port 80 terpakai, ubah `Listen 80` menjadi `Listen 8080` di `httpd.conf` dan buka `localhost:8080/classgallery/`.

Untuk menghemat disk, set `SIMPAN_ASLI` ke `false` di `includes/functions.php` (fitur Bandingkan akan nonaktif).

## 5. Struktur Folder

```
classgallery/
├── *.php              halaman (login, dashboard, album, upload, foto, feed, dll.)
├── config/database.php
├── includes/          auth, csrf, functions, header, footer
├── assets/            css/style.css, js/script.js, js/slideshow.js
├── uploads/           photos, thumbs, originals (diblokir .htaccess)
├── database/          classgallery.sql, update_v2/v3/v4.sql
└── README.md
```

File penting: `includes/functions.php` (pengolahan gambar `proses_upload_foto()`, hak akses, pagination), `includes/auth.php` (sesi dan pembatasan login), `image.php` (penyaji gambar terproteksi).

## 6. Pengujian

Skenario uji minimal:

- **Akun**: registrasi valid/duplikat, login benar/salah, 5x gagal → diblokir, akses tanpa login → ke halaman login
- **Upload**: JPG/PNG/WebP < 5 MB berhasil; file > 5 MB atau `.txt` yang diganti nama `.jpg` ditolak; PNG transparan menjadi JPEG berlatar putih
- **Kompresi**: kualitas 50 menghasilkan file lebih kecil dari 95; JPEG kecil yang sudah terkompresi memakai file asli (0%)
- **Fitur**: watermark, crop, Bandingkan, ZIP, lightbox, slideshow, like, komentar, favorit, tag, kolaborator
- **Keamanan**: akun lain POST hapus → 403; POST tanpa token CSRF → 419; akses langsung `uploads/photos/xxx.jpg` → 403; non-admin membuka `admin_users.php` → 403; admin bisa menghapus data pengguna lain

## 7. Perhitungan Kompresi

```
persen = ((ukuran awal − ukuran akhir) / ukuran awal) × 100%
```

Isi tabel berikut dari halaman *Hasil Pemrosesan* atau *Bandingkan* (angka harus dari pengukuran nyata):

| File uji | Kualitas | Dimensi awal → akhir | Ukuran awal (B) | Ukuran akhir (B) | Persentase |
|---|---|---|---|---|---|
| | | | | | |

## 8. Skenario Demo (3–5 menit)

1. **30 dtk**: tujuan dan 4 proses multimedia (akuisisi, pengolahan, kompresi, distribusi)
2. **30 dtk**: login, dashboard, buat album
3. **90 dtk**: upload foto kamera kualitas 90 lalu 60, plus satu file palsu (ditolak); tunjukkan tabel hasil
4. **60 dtk**: *Bandingkan*, watermark, *Statistik*
5. **30 dtk**: lightbox, unduh ZIP
6. **30 dtk**: akun lain hanya bisa melihat, admin bisa moderasi; tunjukkan `proses_upload_foto()`
