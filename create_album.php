<?php
require_once __DIR__ . '/includes/auth.php';
$user = require_login();

$errors = [];
$data = ['nama_album' => '', 'deskripsi' => '', 'tanggal_kegiatan' => date('Y-m-d')];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    [$errors, $data] = validasi_album($_POST);
    if (!$errors) {
        $st = db()->prepare('INSERT INTO albums (user_id, nama_album, deskripsi, tanggal_kegiatan) VALUES (?,?,?,?)');
        $st->execute([$user['id'], $data['nama_album'], $data['deskripsi'], $data['tanggal_kegiatan']]);
        flash('success', 'Album dibuat. Sekarang unggah foto ke album ini.');
        $baruId = (int)db()->lastInsertId();
        catat_aktivitas((int)$user['id'], 'album_baru', $baruId);
        redirect('upload.php?album=' . $baruId);
    }
}
$judul = 'Buat Album';
include __DIR__ . '/includes/header.php';
?>
<h1>Buat Album Baru</h1>
<?php foreach ($errors as $er): ?><div class="alert alert-error"><?= e($er) ?></div><?php endforeach; ?>
<form method="post" class="form panel">
  <?= csrf_field() ?>
  <label>Nama Album <input type="text" name="nama_album" value="<?= e($data['nama_album']) ?>" required maxlength="100" placeholder="mis. Presentasi Kelompok"></label>
  <label>Tanggal Kegiatan <input type="date" name="tanggal_kegiatan" value="<?= e($data['tanggal_kegiatan']) ?>" required></label>
  <label>Deskripsi <textarea name="deskripsi" rows="4" maxlength="500"><?= e($data['deskripsi']) ?></textarea></label>
  <p class="muted">Foto sampul dapat dipilih setelah ada foto di album (menu Edit Album). Sebelum dipilih, foto pertama dipakai sebagai sampul.</p>
  <div class="actions"><button class="btn" type="submit">Simpan Album</button> <a class="btn btn-light" href="dashboard.php">Batal</a></div>
</form>
<?php include __DIR__ . '/includes/footer.php'; ?>
