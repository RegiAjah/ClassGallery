<?php
// Mengubah keterangan foto (hanya pemilik album)
require_once __DIR__ . '/includes/auth.php';
$user = require_login();
wajib_post();

$id = (int)($_POST['id'] ?? 0);
$st = db()->prepare('SELECT id, album_id FROM photos WHERE id = ?');
$st->execute([$id]);
$foto = $st->fetch();
if (!$foto) { http_response_code(404); die('Foto tidak ditemukan.'); }
wajib_pemilik(get_album((int)$foto['album_id']), $user);

$ket = trim((string)($_POST['keterangan'] ?? ''));
if (mb_strlen($ket) > 255) {
    flash('error', 'Keterangan maksimal 255 karakter.');
} else {
    db()->prepare('UPDATE photos SET keterangan = ? WHERE id = ?')->execute([$ket === '' ? null : $ket, $id]);
    flash('success', 'Keterangan disimpan.');
}
redirect('album.php?id=' . (int)$foto['album_id'] . '&hal=' . max(1, (int)($_POST['hal'] ?? 1)));
