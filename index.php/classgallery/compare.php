<?php
// Perbandingan foto asli vs hasil proses (berdampingan)
require_once __DIR__ . '/includes/auth.php';
$user = require_login();

$id = (int)($_GET['id'] ?? 0);
$st = db()->prepare('SELECT * FROM photos WHERE id = ?');
$st->execute([$id]);
$f = $st->fetch();
if (!$f) { http_response_code(404); die('Foto tidak ditemukan.'); }
$album = get_album((int)$f['album_id']);

$judul = 'Bandingkan Foto';
include __DIR__ . '/includes/header.php';
?>
<h1>Sebelum vs Sesudah</h1>
<p class="meta">Album: <a href="album.php?id=<?= (int)$album['id'] ?>"><?= e($album['nama_album']) ?></a> &middot; File: <?= e($f['nama_file_asli']) ?></p>

<?php if (!$f['mime_asli']): ?>
  <div class="alert alert-error">Salinan file asli foto ini tidak disimpan, sehingga tidak bisa dibandingkan.</div>
<?php else: ?>
<div class="compare">
  <figure class="card">
    <img src="image.php?id=<?= $id ?>&amp;asli=1" alt="Foto asli">
    <figcaption class="card-body">
      <strong>Asli (sebelum)</strong>
      <p class="meta">Dimensi: <?= (int)$f['lebar_asli'] ?> × <?= (int)$f['tinggi_asli'] ?> px</p>
      <p class="meta">Ukuran: <?= e(format_bytes((int)$f['ukuran_awal'])) ?> (<?= (int)$f['ukuran_awal'] ?> B)</p>
      <p class="meta">Format: <?= e($f['mime_asli']) ?></p>
    </figcaption>
  </figure>
  <figure class="card">
    <img src="image.php?id=<?= $id ?>" alt="Foto hasil proses">
    <figcaption class="card-body">
      <strong>Hasil proses (sesudah)</strong>
      <p class="meta">Dimensi: <?= (int)$f['lebar'] ?> × <?= (int)$f['tinggi'] ?> px</p>
      <p class="meta">Ukuran: <?= e(format_bytes((int)$f['ukuran_akhir'])) ?> (<?= (int)$f['ukuran_akhir'] ?> B)</p>
      <p class="meta">Format: image/jpeg · kualitas <?= (int)$f['kualitas'] ?><?= $f['watermark'] ? ' · watermark' : '' ?></p>
    </figcaption>
  </figure>
</div>
<p><strong><?= e(label_kompresi((int)$f['ukuran_awal'], (int)$f['ukuran_akhir'])) ?></strong>
   <?= $f['pakai_asli'] ? ' — file asli dipakai karena hasil kompresi lebih besar.' : '' ?></p>
<p class="muted">Rumus: ((<?= (int)$f['ukuran_awal'] ?> − <?= (int)$f['ukuran_akhir'] ?>) / <?= (int)$f['ukuran_awal'] ?>) × 100% = <?= e(number_format(persen_kompresi((int)$f['ukuran_awal'], (int)$f['ukuran_akhir']), 2)) ?>%</p>
<?php endif; ?>
<p><a class="btn btn-light" href="album.php?id=<?= (int)$album['id'] ?>">← Kembali ke album</a></p>
<?php include __DIR__ . '/includes/footer.php'; ?>
