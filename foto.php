<?php
// Detail foto: gambar besar, like, favorit, komentar, tag
require_once __DIR__ . '/includes/auth.php';
$user = require_login();
$uid  = (int)$user['id'];

$id = (int)($_GET['id'] ?? 0);
$daftar = ambil_foto_list($uid, '', 'p.id = ?', [$id], 'p.id', 1);
if (!$daftar) { http_response_code(404); die('Foto tidak ditemukan.'); }
$f = $daftar[0];
$album = get_album((int)$f['album_id']);
$bolehEdit  = boleh_edit_foto($album, $f, $user);
$bolehHapus = boleh_hapus_foto($album, $f, $user);

$kom = db()->prepare('SELECT c.id, c.user_id, c.isi, c.created_at, u.nama FROM photo_comments c JOIN users u ON u.id = c.user_id WHERE c.photo_id = ? ORDER BY c.id ASC LIMIT 200');
$kom->execute([$id]);
$komentar = $kom->fetchAll();

$tg = db()->prepare('SELECT t.tagged_user_id, u.nama FROM photo_tags t JOIN users u ON u.id = t.tagged_user_id WHERE t.photo_id = ? ORDER BY u.nama');
$tg->execute([$id]);
$tags = $tg->fetchAll();
$sudahTag = array_map('intval', array_column($tags, 'tagged_user_id'));

$calon = [];
if ($bolehEdit) {
    foreach (db()->query('SELECT id, nama FROM users ORDER BY nama')->fetchAll() as $u) {
        if (!in_array((int)$u['id'], $sudahTag, true)) $calon[] = $u;
    }
}

$sk = db()->prepare('SELECT u.nama FROM photo_likes l JOIN users u ON u.id = l.user_id WHERE l.photo_id = ? ORDER BY l.created_at DESC LIMIT 10');
$sk->execute([$id]);
$penyuka = $sk->fetchAll(PDO::FETCH_COLUMN);

$prev = db()->prepare('SELECT id FROM photos WHERE album_id = ? AND id < ? ORDER BY id DESC LIMIT 1');
$prev->execute([$f['album_id'], $id]);
$prevId = (int)$prev->fetchColumn();
$next = db()->prepare('SELECT id FROM photos WHERE album_id = ? AND id > ? ORDER BY id ASC LIMIT 1');
$next->execute([$f['album_id'], $id]);
$nextId = (int)$next->fetchColumn();

$cap = judul_foto($f);
$judul = $cap;
include __DIR__ . '/includes/header.php';
?>
<p><a href="album.php?id=<?= (int)$f['album_id'] ?>">← <?= e($album['nama_album']) ?></a></p>
<div class="detail">
  <div>
    <img class="besar" src="image.php?id=<?= $id ?>" alt="<?= e($cap) ?>">
    <div class="actions">
      <?php if ($prevId): ?><a class="btn btn-light btn-sm" href="foto.php?id=<?= $prevId ?>">‹ Sebelumnya</a><?php endif; ?>
      <?php if ($nextId): ?><a class="btn btn-light btn-sm" href="foto.php?id=<?= $nextId ?>">Berikutnya ›</a><?php endif; ?>
      <a class="btn btn-light btn-sm" href="slideshow.php?id=<?= (int)$f['album_id'] ?>">▶ Slideshow</a>
      <?php if ($f['mime_asli']): ?><a class="btn btn-light btn-sm" href="compare.php?id=<?= $id ?>">Bandingkan</a><?php endif; ?>
      <?php if ($bolehHapus): ?>
      <form method="post" action="delete_photo.php" class="inline" data-confirm="Hapus foto ini?">
        <?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>">
        <button class="btn btn-sm btn-danger" type="submit">Hapus</button>
      </form>
      <?php endif; ?>
    </div>
  </div>

  <div class="panel wide">
    <h2><?= e($cap) ?></h2>
    <p class="meta">Album: <a href="album.php?id=<?= (int)$f['album_id'] ?>"><?= e($album['nama_album']) ?></a> &middot; Diunggah <?= e(date('d-m-Y H:i', strtotime($f['uploaded_at']))) ?><?= $f['pengunggah'] ? ' oleh ' . e($f['pengunggah']) : '' ?></p>
    <p class="meta"><?= (int)$f['lebar'] ?> × <?= (int)$f['tinggi'] ?> px &middot; <?= e(format_bytes((int)$f['ukuran_akhir'])) ?> &middot; <?= e(label_kompresi((int)$f['ukuran_awal'], (int)$f['ukuran_akhir'])) ?></p>

    <?= blok_reaksi($f, 'foto') ?>
    <?php if ($penyuka): ?><p class="meta">Disukai oleh: <?= e(implode(', ', $penyuka)) ?><?= (int)$f['n_like'] > count($penyuka) ? ' dan lainnya' : '' ?></p><?php endif; ?>

    <h3>Orang di foto</h3>
    <?php if ($tags): ?>
      <p>
      <?php foreach ($tags as $t): ?>
        <span class="chip"><?= e($t['nama']) ?>
        <?php if ($bolehEdit || (int)$t['tagged_user_id'] === $uid): ?>
          <form method="post" action="aksi_foto.php" class="inline">
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="aksi" value="hapus_tag">
            <input type="hidden" name="tagged_user_id" value="<?= (int)$t['tagged_user_id'] ?>">
            <button type="submit" class="chip-x" aria-label="Hapus tag" title="Hapus tag">×</button>
          </form>
        <?php endif; ?></span>
      <?php endforeach; ?>
      </p>
    <?php else: ?><p class="muted">Belum ada yang ditandai.</p><?php endif; ?>
    <?php if ($bolehEdit && $calon): ?>
    <form method="post" action="aksi_foto.php" class="cap-form">
      <?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="aksi" value="tag">
      <select name="tagged_user_id" aria-label="Pilih orang"><?php foreach ($calon as $u): ?><option value="<?= (int)$u['id'] ?>"><?= e($u['nama']) ?></option><?php endforeach; ?></select>
      <button class="btn btn-sm btn-light" type="submit">Tandai</button>
    </form>
    <?php endif; ?>

    <h3>Komentar (<?= count($komentar) ?>)</h3>
    <?php foreach ($komentar as $k): ?>
      <div class="komentar">
        <strong><?= e($k['nama']) ?></strong> <span class="meta"><?= e(date('d-m-Y H:i', strtotime($k['created_at']))) ?></span>
        <?php if ((int)$k['user_id'] === $uid || is_owner($album, $user) || is_admin($user)): ?>
        <form method="post" action="aksi_foto.php" class="inline" data-confirm="Hapus komentar ini?">
          <?= csrf_field() ?><input type="hidden" name="aksi" value="hapus_komentar"><input type="hidden" name="komentar_id" value="<?= (int)$k['id'] ?>">
          <button type="submit" class="link-btn">hapus</button>
        </form>
        <?php endif; ?>
        <p><?= nl2br(e($k['isi'])) ?></p>
      </div>
    <?php endforeach; ?>
    <?php if (!$komentar): ?><p class="muted">Belum ada komentar.</p><?php endif; ?>

    <form method="post" action="aksi_foto.php" class="form">
      <?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="aksi" value="komentar">
      <label>Tulis komentar <textarea name="isi" rows="3" maxlength="500" required></textarea></label>
      <button class="btn" type="submit">Kirim</button>
    </form>
  </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
