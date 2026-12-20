<?php
// Foto yang menandai (tag) saya
require_once __DIR__ . '/includes/auth.php';
$user = require_login();
$uid  = (int)$user['id'];
$hal  = max(1, (int)($_GET['hal'] ?? 1));

$join  = ' JOIN photo_tags tg ON tg.photo_id = p.id AND tg.tagged_user_id = ' . $uid;
$total = hitung_foto($join, '', []);
$fotos = ambil_foto_list($uid, $join, '', [], 'tg.created_at DESC, p.id DESC', PER_HALAMAN, ($hal - 1) * PER_HALAMAN);

$judul = 'Foto Saya';
include __DIR__ . '/includes/header.php';
?>
<h1>🏷️ Foto yang Menandai Saya</h1>
<p class="muted">Foto di mana teman menandai Anda. Anda dapat menghapus tag Anda sendiri di halaman detail foto. <a href="favorit.php">← Favorit saya</a></p>
<?php if (!$fotos): ?>
  <p class="empty">Belum ada foto yang menandai Anda.</p>
<?php else: ?>
  <div class="grid photos"><?php foreach ($fotos as $f) echo kartu_foto($f, 'foto_saya'); ?></div>
  <?= render_paging($total, PER_HALAMAN, $hal) ?>
<?php endif; ?>
<?php include __DIR__ . '/includes/footer.php'; ?>
