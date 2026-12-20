<?php
// Foto terpopuler berdasarkan jumlah like (lalu jumlah komentar)
require_once __DIR__ . '/includes/auth.php';
$user = require_login();
$uid  = (int)$user['id'];

$ada = 'EXISTS (SELECT 1 FROM photo_likes x WHERE x.photo_id = p.id)';
$fotos = ambil_foto_list($uid, '', $ada, [], 'n_like DESC, n_komen DESC, p.id DESC', 24);

$judul = 'Foto Terpopuler';
include __DIR__ . '/includes/header.php';
?>
<h1>🔥 Foto Terpopuler</h1>
<p class="muted">Diurutkan dari jumlah like terbanyak, lalu jumlah komentar. Menampilkan hingga 24 foto.</p>
<?php if (!$fotos): ?>
  <p class="empty">Belum ada foto yang disukai. Jadilah yang pertama menekan 🤍 pada sebuah foto.</p>
<?php else: ?>
  <div class="grid photos">
  <?php foreach ($fotos as $i => $f): ?>
    <div class="rank-wrap"><span class="rank">#<?= $i + 1 ?></span><?= kartu_foto($f, 'populer') ?></div>
  <?php endforeach; ?>
  </div>
<?php endif; ?>
<?php include __DIR__ . '/includes/footer.php'; ?>
