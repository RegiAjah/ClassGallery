<?php
require_once __DIR__ . '/includes/auth.php';
$user = require_login();
wajib_post();

$id = (int)($_POST['id'] ?? 0);
$st = db()->prepare('SELECT * FROM photos WHERE id = ?');
$st->execute([$id]);
$foto = $st->fetch();
if (!$foto) { http_response_code(404); die('Foto tidak ditemukan.'); }

$album = get_album((int)$foto['album_id']);
if (!boleh_hapus_foto($album, $foto, $user)) {      // pemilik album, pengunggah, atau admin
    http_response_code(403);
    die('Akses ditolak: hanya pemilik album, pengunggah foto, atau admin yang boleh menghapus.');
}

db()->prepare('UPDATE albums SET cover_photo_id = NULL WHERE cover_photo_id = ?')->execute([$id]);
db()->prepare('DELETE FROM photos WHERE id = ?')->execute([$id]);   // like, komentar, tag, favorit ikut terhapus (CASCADE)
hapus_file_foto($foto['nama_file']);

flash('success', 'Foto dihapus.');
redirect('album.php?id=' . (int)$foto['album_id']);
