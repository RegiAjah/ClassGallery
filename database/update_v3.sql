-- Pembaruan v3: kode pemulihan untuk fitur "Lupa Password" tanpa admin.
-- Jalankan di phpMyAdmin > database classgallery > tab SQL. Data lama aman.
USE classgallery;
ALTER TABLE users ADD COLUMN IF NOT EXISTS kode_pemulihan VARCHAR(255) NULL AFTER role;
