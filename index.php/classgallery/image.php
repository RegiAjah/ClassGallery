<?php
// Menampilkan foto hanya untuk pengguna yang login (folder uploads/ diblokir dari akses langsung).
// ?id=ID               -> foto hasil proses
// ?id=ID&thumb=1       -> thumbnail
// ?id=ID&asli=1        -> salinan file asli (untuk perbandingan)
require_once __DIR__ . '/includes/auth.php';
require_login();
session_write_close();   // lepas kunci session agar banyak gambar bisa dimuat paralel

$id = (int)($_GET['id'] ?? 0);
$st = db()->prepare('SELECT nama_file, mime_asli FROM photos WHERE id = ?');
$st->execute([$id]);
$foto = $st->fetch();

$path = ''; $tipe = 'image/jpeg';
if ($foto) {
    $dasar = pathinfo(basename($foto['nama_file']), PATHINFO_FILENAME);
    if (isset($_GET['asli'])) {
        if ($foto['mime_asli'] && isset(EKSTENSI_MIME[$foto['mime_asli']])) {
            $path = ORIG_DIR . $dasar . '.' . EKSTENSI_MIME[$foto['mime_asli']];
            $tipe = $foto['mime_asli'];
        }
    } else {
        $path = (isset($_GET['thumb']) ? THUMB_DIR : UPLOAD_DIR) . basename($foto['nama_file']);
    }
}
if (!$path || !is_file($path)) { http_response_code(404); exit('Gambar tidak ditemukan.'); }

header('Content-Type: ' . $tipe);
header('Content-Length: ' . filesize($path));
header('Cache-Control: private, max-age=86400');
header('X-Content-Type-Options: nosniff');
readfile($path);
