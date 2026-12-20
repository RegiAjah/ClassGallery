-- ClassGallery v2 (instalasi BARU). Import lewat phpMyAdmin > tab Import.
-- Jika Anda sudah punya database versi sebelumnya, pakai update_v2.sql saja.
CREATE DATABASE IF NOT EXISTS classgallery CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE classgallery;

CREATE TABLE IF NOT EXISTS users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role ENUM('user','admin') NOT NULL DEFAULT 'user',   -- pendaftar pertama otomatis admin
  kode_pemulihan VARCHAR(255) NULL,                    -- hash kode pemulihan (untuk lupa password)
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS albums (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  nama_album VARCHAR(100) NOT NULL,
  deskripsi VARCHAR(500) NOT NULL DEFAULT '',
  tanggal_kegiatan DATE NOT NULL,
  cover_photo_id INT UNSIGNED NULL,   -- foto sampul; NULL = pakai foto pertama
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_nama (nama_album),
  INDEX idx_tanggal (tanggal_kegiatan),
  CONSTRAINT fk_album_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS photos (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  album_id INT UNSIGNED NOT NULL,
  nama_file VARCHAR(64) NOT NULL,          -- nama unik hasil proses (.jpg)
  nama_file_asli VARCHAR(255) NOT NULL,
  keterangan VARCHAR(255) NULL,            -- keterangan foto (bisa diedit pemilik)
  ukuran_awal INT UNSIGNED NOT NULL,       -- byte, file asli yang diunggah
  ukuran_akhir INT UNSIGNED NOT NULL,      -- byte, file yang disimpan
  lebar INT UNSIGNED NOT NULL,
  tinggi INT UNSIGNED NOT NULL,
  lebar_asli INT UNSIGNED NOT NULL DEFAULT 0,
  tinggi_asli INT UNSIGNED NOT NULL DEFAULT 0,
  kualitas TINYINT UNSIGNED NOT NULL DEFAULT 80,   -- kualitas JPEG yang dipilih saat upload
  watermark TINYINT(1) NOT NULL DEFAULT 0,
  pakai_asli TINYINT(1) NOT NULL DEFAULT 0,        -- 1 = file asli dipakai karena hasil proses lebih besar
  mime_asli VARCHAR(20) NULL,                      -- NULL = salinan asli tidak disimpan
  uploader_id INT UNSIGNED NULL,                   -- pengunggah foto (untuk album kolaborasi)
  uploaded_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_album (album_id),
  CONSTRAINT fk_photo_album FOREIGN KEY (album_id) REFERENCES albums(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS login_attempts (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(150) NOT NULL,
  ip VARCHAR(45) NOT NULL,
  waktu TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_ip_waktu (ip, waktu)
) ENGINE=InnoDB;

-- ===== Fitur v4: reaksi, komentar, tag, kolaborasi, aktivitas =====
CREATE TABLE IF NOT EXISTS photo_likes (
  user_id INT UNSIGNED NOT NULL,
  photo_id INT UNSIGNED NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id, photo_id),
  INDEX idx_like_foto (photo_id),
  CONSTRAINT fk_like_user  FOREIGN KEY (user_id)  REFERENCES users(id)  ON DELETE CASCADE,
  CONSTRAINT fk_like_photo FOREIGN KEY (photo_id) REFERENCES photos(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS photo_favorites (
  user_id INT UNSIGNED NOT NULL,
  photo_id INT UNSIGNED NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id, photo_id),
  INDEX idx_fav_foto (photo_id),
  CONSTRAINT fk_fav_user  FOREIGN KEY (user_id)  REFERENCES users(id)  ON DELETE CASCADE,
  CONSTRAINT fk_fav_photo FOREIGN KEY (photo_id) REFERENCES photos(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS photo_comments (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  photo_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  isi VARCHAR(500) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_komen_foto (photo_id),
  CONSTRAINT fk_komen_photo FOREIGN KEY (photo_id) REFERENCES photos(id) ON DELETE CASCADE,
  CONSTRAINT fk_komen_user  FOREIGN KEY (user_id)  REFERENCES users(id)  ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS photo_tags (
  photo_id INT UNSIGNED NOT NULL,
  tagged_user_id INT UNSIGNED NOT NULL,
  tagged_by INT UNSIGNED NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (photo_id, tagged_user_id),
  INDEX idx_tag_user (tagged_user_id),
  CONSTRAINT fk_tag_photo  FOREIGN KEY (photo_id)       REFERENCES photos(id) ON DELETE CASCADE,
  CONSTRAINT fk_tag_user   FOREIGN KEY (tagged_user_id) REFERENCES users(id)  ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS album_collaborators (
  album_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (album_id, user_id),
  INDEX idx_kolab_user (user_id),
  CONSTRAINT fk_kolab_album FOREIGN KEY (album_id) REFERENCES albums(id) ON DELETE CASCADE,
  CONSTRAINT fk_kolab_user  FOREIGN KEY (user_id)  REFERENCES users(id)  ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS activities (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  jenis VARCHAR(30) NOT NULL,              -- album_baru, upload, komentar, like, tag, kolaborator
  album_id INT UNSIGNED NULL,
  photo_id INT UNSIGNED NULL,
  detail VARCHAR(255) NOT NULL DEFAULT '',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_akt_waktu (created_at),
  CONSTRAINT fk_akt_user  FOREIGN KEY (user_id)  REFERENCES users(id)  ON DELETE CASCADE,
  CONSTRAINT fk_akt_album FOREIGN KEY (album_id) REFERENCES albums(id) ON DELETE CASCADE,
  CONSTRAINT fk_akt_photo FOREIGN KEY (photo_id) REFERENCES photos(id) ON DELETE CASCADE
) ENGINE=InnoDB;
