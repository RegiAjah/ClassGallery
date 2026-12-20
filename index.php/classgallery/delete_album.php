<?php
require_once __DIR__ . '/includes/auth.php';
$user = require_login();
wajib_post();

$id = (int)($_POST['id'] ?? 0);
$album = get_album($id);
wajib_boleh_hapus($album, $user);      // pemilik atau admin

$st = db()->prepare('SELECT nama_file FROM photos WHERE album_id = ?');
$st->execute([$id]);
$files = $st->fetchAll(PDO::FETCH_COLUMN);

// Baris foto terhapus otomatis oleh FOREIGN KEY ... ON DELETE CASCADE
$del = db()->prepare('DELETE FROM albums WHERE id = ?');
$del->execute([$id]);
if ($del->rowCount() > 0) {
    foreach ($files as $nama) hapus_file_foto($nama);   // hapus file fisik (hasil, thumbnail, asli)
    flash('success', 'Album dan seluruh fotonya sudah dihapus.');
} else {
    flash('error', 'Album tidak dapat dihapus.');
}
redirect('dashboard.php');
