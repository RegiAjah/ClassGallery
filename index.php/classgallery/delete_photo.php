<?php
require_once __DIR__ . '/includes/auth.php';
$user = require_login();
wajib_post();

$id = (int)($_POST['id'] ?? 0);
$st = db()->prepare('SELECT id, album_id, nama_file FROM photos WHERE id = ?');
$st->execute([$id]);
$foto = $st->fetch();
if (!$foto) { http_response_code(404); die('Foto tidak ditemukan.'); }

wajib_boleh_hapus(get_album((int)$foto['album_id']), $user);   // pemilik atau admin

db()->prepare('UPDATE albums SET cover_photo_id = NULL WHERE cover_photo_id = ?')->execute([$id]);
db()->prepare('DELETE FROM photos WHERE id = ?')->execute([$id]);
hapus_file_foto($foto['nama_file']);

flash('success', 'Foto dihapus.');
redirect('album.php?id=' . (int)$foto['album_id']);
