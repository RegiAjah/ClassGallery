-- Pembaruan untuk database ClassGallery versi sebelumnya (data TIDAK dihapus).
-- Jalankan di phpMyAdmin > database classgallery > tab SQL. (XAMPP memakai MariaDB: sintaks IF NOT EXISTS didukung.)
USE classgallery;

ALTER TABLE users ADD COLUMN IF NOT EXISTS role ENUM('user','admin') NOT NULL DEFAULT 'user' AFTER password;

ALTER TABLE photos
  ADD COLUMN IF NOT EXISTS keterangan VARCHAR(255) NULL AFTER nama_file_asli,
  ADD COLUMN IF NOT EXISTS lebar_asli INT UNSIGNED NOT NULL DEFAULT 0,
  ADD COLUMN IF NOT EXISTS tinggi_asli INT UNSIGNED NOT NULL DEFAULT 0,
  ADD COLUMN IF NOT EXISTS kualitas TINYINT UNSIGNED NOT NULL DEFAULT 80,
  ADD COLUMN IF NOT EXISTS watermark TINYINT(1) NOT NULL DEFAULT 0,
  ADD COLUMN IF NOT EXISTS pakai_asli TINYINT(1) NOT NULL DEFAULT 0,
  ADD COLUMN IF NOT EXISTS mime_asli VARCHAR(20) NULL;

CREATE TABLE IF NOT EXISTS login_attempts (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(150) NOT NULL,
  ip VARCHAR(45) NOT NULL,
  waktu TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_ip_waktu (ip, waktu)
) ENGINE=InnoDB;

-- Jadikan akun pertama (id terkecil) sebagai admin. Ganti dengan WHERE email='...' jika perlu.
UPDATE users SET role = 'admin' ORDER BY id ASC LIMIT 1;
