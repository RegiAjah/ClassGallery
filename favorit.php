<?php
require_once __DIR__ . '/includes/auth.php';
$user = require_login();
$uid  = (int)$user['id'];
$hal  = max(1, (int)($_GET['hal'] ?? 1));

$join  = ' JOIN photo_favorites ff ON ff.photo_id = p.id AND ff.user_id = ' . $uid;
$total = hitung_foto($join, '', []);
$fotos = ambil_foto_list($uid, $join, '', [], 'ff.created_at DESC, p.id DESC', PER_HALAMAN, ($hal - 1) * PER_HALAMAN);

$judul = 'Foto Favorit';
include __DIR__ . '/includes/header.php';
?>
<h1>★ Foto Favorit Saya</h1>
<p class="muted">Foto yang Anda tandai favorit hanya terlihat oleh Anda. <a href="foto_saya.php">Lihat foto yang menandai saya →</a></p>
<?php if (!$fotos): ?>
  <p class="empty">Belum ada favorit. Buka sebuah album lalu klik <strong>☆ Favorit</strong> pada foto.</p>
<?php else: ?>
  <div class="grid photos"><?php foreach ($fotos as $f) echo kartu_foto($f, 'favorit'); ?></div>
  <?= render_paging($total, PER_HALAMAN, $hal) ?>
<?php endif; ?>
<?php include __DIR__ . '/includes/footer.php'; ?>
