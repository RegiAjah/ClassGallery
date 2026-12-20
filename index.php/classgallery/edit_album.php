<?php
require_once __DIR__ . '/includes/auth.php';
$user = require_login();

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$album = get_album($id);
wajib_pemilik($album, $user);          // hanya pemilik

$ps = db()->prepare('SELECT id, nama_file_asli FROM photos WHERE album_id = ? ORDER BY id');
$ps->execute([$id]);
$fotos = $ps->fetchAll();

$errors = [];
$data = ['nama_album' => $album['nama_album'], 'deskripsi' => $album['deskripsi'], 'tanggal_kegiatan' => $album['tanggal_kegiatan']];
$cover = $album['cover_photo_id'] ? (string)$album['cover_photo_id'] : 'auto';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    [$errors, $data] = validasi_album($_POST);
    $cover = (string)($_POST['cover'] ?? 'auto');
    $coverId = null;
    if ($cover !== 'auto') {
        // sampul harus foto milik album ini
        $cek = db()->prepare('SELECT id FROM photos WHERE id = ? AND album_id = ?');
        $cek->execute([(int)$cover, $id]);
        if ($cek->fetch()) $coverId = (int)$cover; else $errors[] = 'Foto sampul tidak valid.';
    }
    if (!$errors) {
        $st = db()->prepare('UPDATE albums SET nama_album = ?, deskripsi = ?, tanggal_kegiatan = ?, cover_photo_id = ? WHERE id = ? AND user_id = ?');
        $st->execute([$data['nama_album'], $data['deskripsi'], $data['tanggal_kegiatan'], $coverId, $id, $user['id']]);
        flash('success', 'Album berhasil diperbarui.');
        redirect('album.php?id=' . $id);
    }
}
$judul = 'Edit Album';
include __DIR__ . '/includes/header.php';
?>
<h1>Edit Album</h1>
<?php foreach ($errors as $er): ?><div class="alert alert-error"><?= e($er) ?></div><?php endforeach; ?>
<form method="post" class="form panel">
  <?= csrf_field() ?>
  <input type="hidden" name="id" value="<?= (int)$id ?>">
  <label>Nama Album <input type="text" name="nama_album" value="<?= e($data['nama_album']) ?>" required maxlength="100"></label>
  <label>Tanggal Kegiatan <input type="date" name="tanggal_kegiatan" value="<?= e($data['tanggal_kegiatan']) ?>" required></label>
  <label>Deskripsi <textarea name="deskripsi" rows="4" maxlength="500"><?= e($data['deskripsi']) ?></textarea></label>

  <fieldset>
    <legend>Foto Sampul</legend>
    <label class="cek"><input type="radio" name="cover" value="auto" <?= $cover === 'auto' ? 'checked' : '' ?>> Otomatis (foto pertama)</label>
    <?php if ($fotos): ?>
    <div class="cover-pick">
      <?php foreach ($fotos as $f): ?>
      <label class="pick">
        <input type="radio" name="cover" value="<?= (int)$f['id'] ?>" <?= $cover === (string)$f['id'] ? 'checked' : '' ?>>
        <img src="image.php?id=<?= (int)$f['id'] ?>&amp;thumb=1" alt="<?= e($f['nama_file_asli']) ?>" loading="lazy">
      </label>
      <?php endforeach; ?>
    </div>
    <?php else: ?><p class="muted">Belum ada foto di album ini.</p><?php endif; ?>
  </fieldset>

  <div class="actions"><button class="btn" type="submit">Simpan Perubahan</button> <a class="btn btn-light" href="album.php?id=<?= (int)$id ?>">Batal</a></div>
</form>
<?php include __DIR__ . '/includes/footer.php'; ?>
