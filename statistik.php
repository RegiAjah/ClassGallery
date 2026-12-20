<?php
require_once __DIR__ . '/includes/auth.php';
$user = require_login();

$tot = db()->query('SELECT COUNT(*) AS n, COALESCE(SUM(ukuran_awal),0) AS awal, COALESCE(SUM(ukuran_akhir),0) AS akhir,
                           COALESCE(SUM(pakai_asli),0) AS asli, COALESCE(AVG(kualitas),0) AS kual FROM photos')->fetch();
$per = db()->query('SELECT a.id, a.nama_album, COUNT(p.id) AS n, COALESCE(SUM(p.ukuran_awal),0) AS awal, COALESCE(SUM(p.ukuran_akhir),0) AS akhir
                    FROM albums a LEFT JOIN photos p ON p.album_id = a.id
                    GROUP BY a.id, a.nama_album ORDER BY awal DESC')->fetchAll();
$maks = 1;
foreach ($per as $r) $maks = max($maks, (int)$r['awal'], (int)$r['akhir']);
function lebar_bar(int $v, int $maks): string { return number_format($v / $maks * 100, 1, '.', ''); }

$judul = 'Statistik';
include __DIR__ . '/includes/header.php';
?>
<h1>Statistik Kompresi</h1>
<div class="stats">
  <div class="stat"><strong><?= (int)$tot['n'] ?></strong><span>Foto diproses</span></div>
  <div class="stat"><strong><?= e(format_bytes((int)$tot['awal'])) ?></strong><span>Total sebelum</span></div>
  <div class="stat"><strong><?= e(format_bytes((int)$tot['akhir'])) ?></strong><span>Total sesudah</span></div>
  <div class="stat"><strong><?= e(format_bytes(max(0, (int)$tot['awal'] - (int)$tot['akhir']))) ?></strong><span>Ruang dihemat</span></div>
</div>
<?php if ((int)$tot['n'] > 0): ?>
  <p>Hasil keseluruhan: <strong><?= e(label_kompresi((int)$tot['awal'], (int)$tot['akhir'])) ?></strong> &middot;
     Rata-rata kualitas JPEG: <?= e(number_format((float)$tot['kual'], 1)) ?> &middot;
     Foto yang memakai file asli: <?= (int)$tot['asli'] ?></p>
<?php endif; ?>

<h2>Per Album</h2>
<?php if (!$per): ?>
  <p class="empty">Belum ada album.</p>
<?php else: ?>
<div class="panel wide">
  <?php foreach ($per as $r): ?>
  <div class="bar-block">
    <p><a href="album.php?id=<?= (int)$r['id'] ?>"><strong><?= e($r['nama_album']) ?></strong></a>
       <span class="meta">&middot; <?= (int)$r['n'] ?> foto<?= (int)$r['n'] > 0 ? ' &middot; ' . e(label_kompresi((int)$r['awal'], (int)$r['akhir'])) : '' ?></span></p>
    <div class="bar-row"><span class="lbl">Sebelum</span><div class="bar-track"><i class="b-awal" style="width:<?= lebar_bar((int)$r['awal'], $maks) ?>%"></i></div><span class="val"><?= e(format_bytes((int)$r['awal'])) ?></span></div>
    <div class="bar-row"><span class="lbl">Sesudah</span><div class="bar-track"><i class="b-akhir" style="width:<?= lebar_bar((int)$r['akhir'], $maks) ?>%"></i></div><span class="val"><?= e(format_bytes((int)$r['akhir'])) ?></span></div>
  </div>
  <?php endforeach; ?>
</div>
<?php endif; ?>
<?php include __DIR__ . '/includes/footer.php'; ?>
