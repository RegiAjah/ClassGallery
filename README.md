# ClassGallery v2 — Galeri Multimedia Dokumentasi Kegiatan Kelas

Aplikasi web PHP native + MySQL/MariaDB (XAMPP) untuk menyimpan foto kegiatan kelas dalam album, dengan **pengolahan dan kompresi JPEG otomatis memakai PHP GD**.

> Catatan: kode ini belum diuji di lingkungan pembuatnya (tanpa PHP). Jalankan skenario di bagian 7 dan laporkan bila ada error.

## 1. Alur Sistem

```
Login → Pilih/Buat Album → Upload Foto (+ pilih kualitas, watermark) → Validasi Gambar
      → Putar EXIF → Crop (opsional) → Resize → Watermark → Kompresi JPEG (fallback ke file asli bila membesar)
      → Simpan File + Metadata → Tampilkan di Album → Dilihat/Dibandingkan/Diunduh Pengguna yang Berhak
```

| Proses multimedia | Implementasi |
|---|---|
| Akuisisi | `upload.php`: multi-file, pratinjau di browser |
| Pengolahan | `proses_upload_foto()`: validasi isi file, EXIF, crop opsional, resize maks 1920 px (rasio tetap, tidak diperbesar), watermark teks, thumbnail 400 px |
| Kompresi | `imagejpeg()` dengan kualitas pilihan (50–95); ukuran awal/akhir tersimpan; fallback ke file asli |
| Distribusi | `album.php`, lightbox, `compare.php`, `download_album.php`, `image.php` (hanya untuk yang login) |
| Keamanan | password hash, CSRF, prepared statement, escape output, validasi MIME, hak akses, pembatasan login, `.htaccess` |

## 2. Daftar Fitur (v1 + v2)

| # | Fitur | Lokasi |
|---|---|---|
| 1 | Pilihan kualitas kompresi saat upload (50/60/70/80/90/95) | `upload.php`, kolom `photos.kualitas` |
| 2 | Fallback ke file asli bila hasil kompresi lebih besar (khusus JPEG yang tidak di-resize/diputar/diberi watermark) | `proses_upload_foto()`, kolom `pakai_asli` |
| 3 | Perbandingan sebelum/sesudah berdampingan (foto, dimensi, ukuran, rumus) | `compare.php`, `uploads/originals/` |
| 4 | Watermark teks (font bawaan GD, karakter ASCII) | `beri_watermark()` |
| 5 | Statistik penghematan total + grafik batang per album | `statistik.php`, ringkasan di dashboard |
| 6 | Unduh album sebagai ZIP | `download_album.php` (butuh `extension=zip`) |
| 7 | Keterangan foto yang bisa diedit + lightbox geser kiri/kanan (tombol, panah keyboard, swipe) | `edit_photo.php`, `script.js` |
| 8 | Edit profil dan ganti password | `profile.php` |
| 9 | Pagination (12 per halaman) untuk album dan foto | `render_paging()` |
| 10 | Pembatasan login: 5x gagal per email+IP atau 20x per IP dalam 15 menit | `includes/auth.php`, tabel `login_attempts` |
| 11 | Role admin (moderasi: boleh menghapus album/foto pengguna lain) | kolom `users.role`, `boleh_hapus()` |
| 13 | Tombol mata untuk menampilkan/menyembunyikan password | `script.js` |
| 14 | Crop gambar ke rasio 1:1 / 4:3 / 3:4 / 16:9 dengan posisi fokus (tengah/atas/bawah/kiri/kanan) saat upload, ada pratinjau | `crop_gambar()`, `upload.php` |
| 15 | **Like** pada foto (toggle, jumlah, daftar penyuka) | `aksi_foto.php`, tabel `photo_likes` |
| 16 | **Komentar** pada foto (hapus oleh penulis, pemilik album, admin) | `foto.php`, `aksi_foto.php`, tabel `photo_comments` |
| 17 | **Favorit** pribadi + halaman Favorit | `favorit.php`, tabel `photo_favorites` |
| 18 | **Tag orang** di foto + halaman "Foto yang menandai saya" | `foto.php`, `foto_saya.php`, tabel `photo_tags` |
| 19 | **Slideshow** layar penuh (putar/jeda, kecepatan, keyboard) | `slideshow.php`, `assets/js/slideshow.js` |
| 20 | **Foto terpopuler** (halaman Populer + ringkasan di dashboard) | `populer.php`, `dashboard.php` |
| 21 | **Album kolaborasi**: kolaborator boleh upload; kelola oleh pemilik | `kolaborator.php`, tabel `album_collaborators`, kolom `photos.uploader_id` |
| 22 | **Feed aktivitas** (album baru, upload, komentar, like, tag, kolaborator) | `feed.php`, tabel `activities` |
| 23 | Tema **scrapbook** (polaroid, selotip, tulisan tangan) + animasi kecil: kartu naik saat dimuat, like meletup, konfeti setelah upload, kilau saat foto dimuat | `assets/css/style.css` (bagian paling bawah), `assets/js/script.js` (bagian 7) |
| 12 | Lupa password mandiri: email + **kode pemulihan** (dibuat saat registrasi atau di Profil, tampil sekali, sekali pakai) | `lupa_password.php`, kolom `users.kode_pemulihan` |
| 12b | Cadangan: admin mereset password lewat menu **Pengguna** | `admin_users.php` |

## 3. Hak Akses

| Aksi | Pemilik album | Admin | Pengguna lain |
|---|---|---|---|
| Lihat, bandingkan, unduh ZIP | ✔ | ✔ | ✔ |
| Like, favorit, komentar | ✔ | ✔ | ✔ |
| Edit album, sampul, kelola kolaborator | ✔ | ✘ | ✘ |
| Upload foto | ✔ | ✘ | ✘ (kecuali **kolaborator** album itu ✔) |
| Keterangan dan tag foto | ✔ | ✘ | hanya pengunggah foto itu |
| Hapus foto | ✔ | ✔ | hanya pengunggah foto itu |
| Hapus album | ✔ | ✔ | ✘ |

Pendaftar **pertama** otomatis menjadi admin. Menjadikan admin akun lain: phpMyAdmin → tabel `users` → ubah kolom `role` menjadi `admin`.

### Lupa password
- **Mandiri (tanpa admin)**: di halaman login klik *Lupa password?*, isi email, kode pemulihan (format `XXXX-XXXX-XXXX`), dan password baru. Kode dibuat otomatis saat registrasi dan ditampilkan sekali di halaman login. Akun lama yang belum punya kode: login, buka *Profil → Kode Pemulihan → Buat Kode Pemulihan Baru*. Setelah dipakai, kode diganti otomatis dengan kode baru (ditampilkan sekali lagi). Percobaan salah dibatasi seperti login.
- **Lewat admin** (jika kode hilang): minta admin kelas membuka menu *Pengguna* → *Reset Password*. Admin memberikan password sementara; pengguna login lalu menggantinya di *Profil → Ganti Password*. Reset juga membuka blokir percobaan login.
- **Admin sendiri yang lupa** (tidak ada admin lain): buka phpMyAdmin → database `classgallery` → tab SQL, jalankan (ganti emailnya):
  ```sql
  UPDATE users SET password = '$2y$10$abcdefghijklmnopqrstuuN4o.wwB/HU2NIpk3Z4IDGgxzMEgaMFK' WHERE email = 'emailanda@kelas.test';
  DELETE FROM login_attempts;
  ```
  Lalu login dengan password sementara `Reset12345` dan **segera ganti** di Profil. Jangan membiarkan password ini dipakai terus.
- Tidak ada reset lewat email karena XAMPP lokal tidak mengirim email secara bawaan.

## 4. Struktur Folder

```
classgallery/
├── index.php login.php register.php logout.php
├── dashboard.php create_album.php edit_album.php delete_album.php
├── album.php upload.php delete_photo.php edit_photo.php
├── compare.php statistik.php download_album.php profile.php image.php admin_users.php lupa_password.php
├── config/database.php
├── includes/ auth.php header.php footer.php functions.php csrf.php
├── assets/css/style.css  assets/js/script.js
├── uploads/ photos/ thumbs/ originals/        (diblokir .htaccess)
├── database/ classgallery.sql  update_v2.sql  update_v3.sql  update_v4.sql
└── README.md
```

## 5. Instalasi (XAMPP, Windows)

1. Jalankan XAMPP Control Panel (Run as administrator) → **Start Apache** dan **Start MySQL**.
2. Aktifkan ekstensi: Apache → Config → PHP (php.ini), hapus `;` pada `extension=gd`, `extension=fileinfo`, `extension=exif`, `extension=zip`. Simpan, lalu Stop → Start Apache.
3. Ekstrak folder `classgallery` ke `C:\xampp\htdocs\`.
4. Database:
   - **Instalasi baru**: phpMyAdmin (`http://localhost/phpmyadmin`) → tab Import → `database/classgallery.sql`.
   - **Sudah punya database versi sebelumnya**: pilih database `classgallery` → tab SQL → tempel isi `database/update_v2.sql`, `update_v3.sql`, lalu **`update_v4.sql`** (yang belum pernah dijalankan) → Go. Data lama aman. Foto lama tidak punya salinan asli, jadi tombol Bandingkan tidak muncul untuk foto lama.
5. Buka `http://localhost/classgallery/`.

Jika Apache gagal start karena port 80 terpakai, ubah `Listen 80` menjadi `Listen 8080` di httpd.conf dan buka `localhost:8080/classgallery/`.

## 6. Cara Memakai

1. Daftar (email boleh contoh seperti `budi@kelas.test`, password min. 8 karakter) lalu login.
2. Buat album → upload foto: pilih kualitas dan (opsional) watermark → *Upload & Proses*. Tabel hasil menampilkan sebelum, sesudah, persentase, dimensi, dan catatan.
3. Di album: klik foto untuk lightbox (← →), *Bandingkan*, edit keterangan, *Unduh ZIP*, *Edit / Sampul*.
4. *Statistik* menampilkan penghematan total dan grafik per album.
5. Uji akun kedua: bisa melihat dan mengunduh, tidak bisa mengubah. Uji akun admin: bisa menghapus.

Catatan: salinan asli disimpan di `uploads/originals/` untuk fitur perbandingan sehingga pemakaian disk bertambah. Untuk mematikannya, ubah `SIMPAN_ASLI` menjadi `false` di `includes/functions.php`.

## 7. Tabel Pengujian

| No | Skenario | Hasil yang diharapkan |
|---|---|---|
| 1 | Registrasi valid; email sama / password < 8 | Berhasil; ditolak dengan pesan |
| 2 | Login benar / password salah | Dashboard / "Email atau password salah." |
| 3 | 5x login gagal berturut-turut | Pesan "Terlalu banyak percobaan…" (15 menit) |
| 4 | Buka `dashboard.php` tanpa login | Diarahkan ke login |
| 5 | Buat album; muncul di dashboard | Ya |
| 6 | Upload JPG/PNG/WebP < 5 MB | Berhasil, foto di album yang dipilih |
| 7 | File > 5 MB; `.txt` diganti nama `.jpg` | Ditolak |
| 8 | Foto kamera ponsel (resolusi besar) kualitas 80 | Dimensi ≤ 1920 px, ukuran umumnya berkurang |
| 9 | Foto yang sama kualitas 50 vs 95 | Ukuran 50 < 95 (bandingkan di tabel hasil) |
| 10 | JPEG kecil sudah terkompresi (mis. hasil unduhan) | Jika hasil lebih besar: "File asli dipakai", persentase 0% |
| 11 | PNG transparan | Menjadi JPEG berlatar putih |
| 12 | Upload dengan watermark | Teks tampak di pojok kanan bawah |
| 13 | Klik *Bandingkan* | Dua gambar berdampingan + rumus sesuai angka di database |
| 14 | Edit keterangan foto | Tersimpan dan tampil di kartu serta lightbox |
| 15 | Lightbox: tombol/panah/swipe | Pindah antar foto; Esc menutup |
| 16 | *Unduh ZIP* | File ZIP berisi semua foto album |
| 17 | Upload > 12 foto / album > 12 | Muncul pagination |
| 18 | Cari album, filter tanggal, urutan, "Album saya" | Daftar menyesuaikan |
| 19 | Statistik | Total dan grafik sesuai data |
| 20 | Ganti password (lama salah / benar) | Ditolak / berhasil, login ulang dengan password baru |
| 21 | User B melihat album A | Bisa lihat dan unduh; tidak ada tombol ubah/hapus |
| 22 | User B kirim POST hapus ke album/foto A | HTTP 403 |
| 23 | Admin menghapus foto/album user lain | Berhasil |
| 24 | POST tanpa token CSRF | HTTP 419 |
| 25 | Buka `/classgallery/uploads/photos/xxx.jpg` langsung | 403 Forbidden |
| 26 | Logout | Sesi berakhir |
| 27 | Admin klik Reset Password pada pengguna lain | Password sementara tampil sekali; password lama tidak berlaku; login dengan yang baru berhasil |
| 28 | Pengguna biasa membuka `admin_users.php` | HTTP 403 |
| 29 | Registrasi baru | Kode pemulihan tampil di halaman login (sekali) |
| 30 | Lupa password dengan email + kode benar | Password berganti, kode baru tampil, kode lama ditolak |
| 31 | Lupa password dengan kode salah 5x | Diblokir sementara |
| 32 | Upload foto lanskap dengan crop 1:1, posisi tengah | Hasil persegi (lebar = tinggi), dimensi tercatat; pratinjau sebelum upload menunjukkan potongan yang sama |
| 33 | Foto yang sama dengan posisi kiri vs kanan | Bagian yang dipotong berbeda |
| 34 | Upload tanpa crop | Rasio asli tetap terjaga |
| 35 | Klik 🤍 pada foto dua kali | Like bertambah lalu batal; jumlah dan feed menyesuaikan |
| 36 | Kirim komentar; hapus komentar sendiri; coba hapus komentar orang lain (bukan pemilik/admin) | Terkirim; terhapus; tombol hapus tidak ada / 403 |
| 37 | Klik ☆ Favorit, buka menu Favorit | Foto muncul; klik ★ lagi menghapusnya |
| 38 | Pemilik menandai teman di foto; teman membuka "Foto saya" | Foto tampil di daftar teman |
| 39 | Slideshow: putar, jeda, panah keyboard, ubah kecepatan, layar penuh | Berfungsi |
| 40 | Beri 2 like berbeda pada 2 foto | Urutan di Populer sesuai jumlah like |
| 41 | Pemilik menambah kolaborator (email valid / tidak ada / dirinya sendiri) | Berhasil / ditolak / ditolak |
| 42 | Kolaborator mengunggah foto ke album itu | Berhasil; ia bisa menghapus foto miliknya sendiri tetapi tidak foto orang lain |
| 43 | Pengguna non-kolaborator POST ke upload album orang lain | HTTP 403 |
| 44 | Buka menu Aktivitas | Daftar kegiatan terbaru tampil dengan tautan |
| 45 | Klik 🤍 pada foto | Tombol membesar dan hati-hati kecil beterbangan | 
| 46 | Upload foto berhasil | Konfeti jatuh sebentar | 
| 47 | Sistem dengan mode "kurangi gerakan" aktif | Animasi tidak berjalan |

## 8. Perhitungan Kompresi

Rumus: `persen = ((ukuran awal − ukuran akhir) / ukuran awal) × 100%`. Angka tidak ditulis di sini karena harus berasal dari pengukuran nyata. Isi tabel dari halaman *Hasil Pemrosesan* atau *Bandingkan*:

| File uji | Kualitas | Dimensi awal → akhir | Ukuran awal (B) | Ukuran akhir (B) | Persentase |
|---|---|---|---|---|---|
| | | | | | |

## 9. Fungsi Setiap File

| File | Fungsi |
|---|---|
| `index.php`, `login.php`, `register.php`, `logout.php` | Pintu masuk dan autentikasi (login dibatasi percobaan gagal; pendaftar pertama jadi admin) |
| `dashboard.php` | Statistik ringkas, kartu album, pencarian, filter, urutan, pagination |
| `create_album.php`, `edit_album.php` | Membuat/mengubah album dan memilih sampul |
| `delete_album.php`, `delete_photo.php` | Menghapus data + file fisik (pemilik atau admin) |
| `album.php` | Detail album, grid foto, info kompresi, keterangan, pagination |
| `edit_photo.php` | Menyimpan keterangan foto (pemilik) |
| `upload.php` | Upload multi-foto, pilihan kualitas dan watermark, tabel hasil |
| `compare.php` | Perbandingan foto asli vs hasil proses |
| `statistik.php` | Total penghematan dan grafik batang per album |
| `download_album.php` | Unduh album sebagai ZIP |
| `profile.php` | Statistik pribadi, edit profil, ganti password |
| `admin_users.php` | Daftar pengguna dan reset password oleh admin |
| `lupa_password.php` | Reset password mandiri memakai kode pemulihan |
| `foto.php` | Detail foto: like, favorit, komentar, tag |
| `aksi_foto.php` | Memproses like, favorit, komentar, tag (POST + CSRF) |
| `favorit.php`, `foto_saya.php`, `populer.php` | Daftar foto favorit, foto yang menandai saya, foto terpopuler |
| `feed.php` | Feed aktivitas seluruh kelas |
| `slideshow.php` | Slideshow album layar penuh |
| `kolaborator.php` | Menambah/menghapus kolaborator album (pemilik) |
| `image.php` | Menyajikan foto/thumbnail/asli hanya untuk pengguna login |
| `config/database.php` | Koneksi PDO |
| `includes/auth.php` | Session, cek login, pembatasan login |
| `includes/csrf.php` | Token CSRF |
| `includes/functions.php` | Helper, hak akses, pagination, pengolahan dan kompresi gambar GD |
| `includes/header.php`, `footer.php` | Kerangka halaman dan navigasi |
| `assets/css/style.css`, `assets/js/script.js` | Tampilan responsif; pratinjau upload, konfirmasi hapus, lightbox |
| `database/classgallery.sql`, `update_v2.sql` | Skema baru / pembaruan dari versi sebelumnya |

## 10. Skenario Demo 3–5 Menit

1. **(30 dtk)** Tujuan dan 4 proses multimedia.
2. **(30 dtk)** Login, dashboard, buat album.
3. **(90 dtk)** Upload foto kamera ponsel kualitas 90 lalu kualitas 60, serta satu file palsu (ditolak). Tunjuk tabel hasil.
4. **(60 dtk)** *Bandingkan* sebelum/sesudah, watermark, lalu *Statistik*.
5. **(30 dtk)** Lightbox, unduh ZIP.
6. **(30 dtk)** Akun lain: hanya bisa melihat; admin: bisa moderasi. Tunjukkan `proses_upload_foto()` dan rumus kompresi.
#   C l a s s G a l l e r y  
 