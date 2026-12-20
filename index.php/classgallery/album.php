<?php
require_once __DIR__ . '/includes/auth.php';
$user = require_login();

$id = (int)($_GET['id'] ?? 0);
$album = get_album($id);
if (!$album) { http_response_code(404); die('Album tidak ditemukan.'); }
$pemilik = is_owner($album, $user);
$bolehHapus = boleh_hapus($album, $user);

$hal = max(1, (int)($_GET['hal'] ?? 1));
$sum = db()->prepare('SELECT COUNT(*) AS n, COALESCE(SUM(ukuran_awal),0) AS awal, COALESCE(SUM(ukuran_akhir),0) AS akhir, MIN(id) AS pertama FROM photos WHERE album_id = ?');
$sum->execute([$id]);
$ringkas = $sum->fetch();
$jumlahFoto = (int)$ringkas['n'];

$st = db()->prepare('SELECT * FROM photos WHERE album_id = ? ORDER BY uploaded_at DESC, id DESC LIMIT ' . (int)PER_HALAMAN . ' OFFSET ' . (int)(($hal - 1) * PER_HALAMAN));
$st->execute([$id]);
$fotos = $st->fetchAll();

$sampulId = $album['cover_photo_id'] ? (int)$album['cover_photo_id'] : (int)$ringkas['pertama'];

$judul = $album['nama_album'];
include __DIR__ . '/includes/header.php';
?>
<div class="album-head">
  <div>
    <h1><?= e($album['nama_album']) ?></h1>
    <p class="meta">📅 <?= e(format_tanggal($album['tanggal_kegiatan'])) ?> &middot; 🖼️ <?= $jumlahFoto ?> foto &middot; Pemilik: <?= e($album['pemilik']) ?></p>
    <?php if ($jumlahFoto > 0): ?>
      <p class="meta">Total: <?= e(format_bytes((int)$ringkas['awal'])) ?> → <?= e(format_bytes((int)$ringkas['akhir'])) ?> (<?= e(label_kompresi((int)$ringkas['awal'], (int)$ringkas['akhir'])) ?>)</p>
    <?php endif; ?>
    <p><?= nl2br(e($album['deskripsi'])) ?></p>
  </div>
  <div class="actions">
    <a class="btn btn-light" href="dashboard.php">← Kembali</a>
    <?php if ($jumlahFoto > 0): ?><a class="btn btn-light" href="download_album.php?id=<?= (int)$id ?>">⬇ Unduh ZIP</a><?php endif; ?>
    <?php if ($pemilik): ?>
      <a class="btn" href="upload.php?album=<?= (int)$id ?>">+ Upload Foto</a>
      <a class="btn btn-light" href="edit_album.php?id=<?= (int)$id ?>">Edit / Sampul</a>
    <?php endif; ?>
    <?php if ($bolehHapus): ?>
      <form method="post" action="delete_album.php" class="inline" data-confirm="Hapus album ini beserta SEMUA fotonya? Tindakan ini tidak dapat dibatalkan.">
        <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$id ?>">
        <button class="btn btn-danger" type="submit">Hapus Album<?= !$pemilik ? ' (admin)' : '' ?></button>
      </form>
    <?php endif; ?>
  </div>
</div>
<?php if (!$bolehHapus): ?><p class="muted">Anda hanya dapat melihat album ini. Mengubah atau menghapus hanya bisa dilakukan oleh pemilik album.</p><?php endif; ?>

<?php if (!$fotos): ?>
  <p class="empty">Album ini belum berisi foto.</p>
<?php else: ?>
<div class="grid photos">
  <?php foreach ($fotos as $f):
      $cap = ($f['keterangan'] !== null && $f['keterangan'] !== '') ? $f['keterangan'] : $f['nama_file_asli'];
  ?>
  <figure class="card photo">
    <a href="image.php?id=<?= (int)$f['id'] ?>" data-lightbox data-caption="<?= e($cap) ?>">
      <img src="image.php?id=<?= (int)$f['id'] ?>&amp;thumb=1" alt="<?= e($cap) ?>" loading="lazy">
    </a>
    <figcaption class="card-body">
      <strong><?= e($cap) ?></strong><?= (int)$f['id'] === $sampulId ? ' <span class="badge">Sampul</span>' : '' ?>
      <?php if ($f['keterangan'] !== null && $f['keterangan'] !== ''): ?><p class="meta">File: <?= e($f['nama_file_asli']) ?></p><?php endif; ?>
      <p class="meta">Diunggah <?= e(date('d-m-Y H:i', strtotime($f['uploaded_at']))) ?></p>
      <p class="meta">Dimensi: <?= (int)$f['lebar'] ?> × <?= (int)$f['tinggi'] ?> px · Kualitas JPEG <?= (int)$f['kualitas'] ?></p>
      <p class="meta">Sebelum: <?= e(format_bytes((int)$f['ukuran_awal'])) ?> → Sesudah: <?= e(format_bytes((int)$f['ukuran_akhir'])) ?></p>
      <p class="meta"><?= e(label_kompresi((int)$f['ukuran_awal'], (int)$f['ukuran_akhir'])) ?></p>
      <?php if ($f['pakai_asli']): ?><p class="meta"><span class="tag">File asli dipakai (hasil kompresi lebih besar)</span></p><?php endif; ?>
      <?php if ($f['watermark']): ?><p class="meta"><span class="tag">Watermark</span></p><?php endif; ?>

      <?php if ($pemilik): ?>
      <form method="post" action="edit_photo.php" class="cap-form">
        <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$f['id'] ?>"><input type="hidden" name="hal" value="<?= (int)$hal ?>">
        <input type="text" name="keterangan" value="<?= e($f['keterangan'] ?? '') ?>" maxlength="255" placeholder="Keterangan foto..." aria-label="Keterangan foto">
        <button class="btn btn-sm btn-light" type="submit">Simpan</button>
      </form>
      <?php endif; ?>

      <div class="actions">
        <a class="btn btn-sm btn-light" href="image.php?id=<?= (int)$f['id'] ?>" data-lightbox data-caption="<?= e($cap) ?>">Lihat</a>
        <?php if ($f['mime_asli']): ?><a class="btn btn-sm btn-light" href="compare.php?id=<?= (int)$f['id'] ?>">Bandingkan</a><?php endif; ?>
        <?php if ($bolehHapus): ?>
        <form method="post" action="delete_photo.php" class="inline" data-confirm="Hapus foto ini?">
          <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$f['id'] ?>">
          <button class="btn btn-sm btn-danger" type="submit">Hapus</button>
        </form>
        <?php endif; ?>
      </div>
    </figcaption>
  </figure>
  <?php endforeach; ?>
</div>
<?= render_paging($jumlahFoto, PER_HALAMAN, $hal, ['id' => $id]) ?>
<?php endif; ?>
<?php include __DIR__ . '/includes/footer.php'; ?>
