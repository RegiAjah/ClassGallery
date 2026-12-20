<?php
// Slideshow layar penuh untuk foto dalam album
require_once __DIR__ . '/includes/auth.php';
$user = require_login();
session_write_close();

$id = (int)($_GET['id'] ?? 0);
$album = get_album($id);
if (!$album) { http_response_code(404); die('Album tidak ditemukan.'); }

$st = db()->prepare('SELECT id, nama_file_asli, keterangan FROM photos WHERE album_id = ? ORDER BY id ASC');
$st->execute([$id]);
$daftar = [];
foreach ($st->fetchAll() as $p) $daftar[] = ['id' => (int)$p['id'], 'cap' => judul_foto($p)];
if (!$daftar) { http_response_code(404); die('Album ini belum berisi foto.'); }
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Slideshow - <?= e($album['nama_album']) ?></title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="show-body">
<div id="show" data-foto="<?= e(json_encode($daftar)) ?>">
  <div class="show-top">
    <a href="album.php?id=<?= (int)$id ?>">← <?= e($album['nama_album']) ?></a>
    <button type="button" id="sh-full">⛶ Layar penuh</button>
  </div>
  <img src="" alt="">
  <p id="sh-cap"></p>
  <div class="show-ctrl">
    <button type="button" id="sh-prev" aria-label="Sebelumnya">‹</button>
    <button type="button" id="sh-play">⏸ Jeda</button>
    <button type="button" id="sh-next" aria-label="Berikutnya">›</button>
    <select id="sh-speed" aria-label="Kecepatan">
      <option value="2">2 dtk</option><option value="4" selected>4 dtk</option><option value="7">7 dtk</option>
    </select>
  </div>
</div>
<script src="assets/js/slideshow.js"></script>
</body>
</html>
