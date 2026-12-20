<?php
// Mengelola kolaborator album (hanya pemilik): kolaborator boleh mengunggah foto ke album ini
require_once __DIR__ . '/includes/auth.php';
$user = require_login();

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$album = get_album($id);
wajib_pemilik($album, $user);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $aksi = (string)($_POST['aksi'] ?? '');
    if ($aksi === 'tambah') {
        $email = trim((string)($_POST['email'] ?? ''));
        $st = db()->prepare('SELECT id, nama FROM users WHERE email = ?');
        $st->execute([$email]);
        $u = $st->fetch();
        if (!$u) {
            flash('error', 'Pengguna dengan email itu tidak ditemukan.');
        } elseif ((int)$u['id'] === (int)$user['id']) {
            flash('error', 'Anda sudah menjadi pemilik album ini.');
        } else {
            $ins = db()->prepare('INSERT IGNORE INTO album_collaborators (album_id, user_id) VALUES (?, ?)');
            $ins->execute([$id, $u['id']]);
            if ($ins->rowCount() > 0) {
                catat_aktivitas((int)$user['id'], 'kolaborator', $id, null, $u['nama']);
                flash('success', $u['nama'] . ' sekarang menjadi kolaborator.');
            } else {
                flash('error', 'Pengguna ini sudah menjadi kolaborator.');
            }
        }
    } elseif ($aksi === 'hapus') {
        db()->prepare('DELETE FROM album_collaborators WHERE album_id = ? AND user_id = ?')->execute([$id, (int)($_POST['user_id'] ?? 0)]);
        flash('success', 'Kolaborator dihapus.');
    }
    redirect('kolaborator.php?id=' . $id);
}

$ks = db()->prepare('SELECT u.id, u.nama, u.email, c.created_at FROM album_collaborators c JOIN users u ON u.id = c.user_id WHERE c.album_id = ? ORDER BY u.nama');
$ks->execute([$id]);
$daftar = $ks->fetchAll();

$judul = 'Kolaborator Album';
include __DIR__ . '/includes/header.php';
?>
<h1>🤝 Kolaborator: <?= e($album['nama_album']) ?></h1>
<p class="muted">Kolaborator boleh <strong>mengunggah foto</strong> ke album ini dan mengelola foto yang ia unggah sendiri. Mengedit atau menghapus album tetap hanya untuk Anda (dan admin untuk penghapusan).</p>

<form method="post" class="form panel">
  <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$id ?>"><input type="hidden" name="aksi" value="tambah">
  <label>Email teman yang sudah terdaftar <input type="email" name="email" required placeholder="teman@kelas.test"></label>
  <button class="btn" type="submit">Tambah Kolaborator</button>
</form>

<h2>Daftar Kolaborator</h2>
<?php if (!$daftar): ?>
  <p class="empty">Belum ada kolaborator.</p>
<?php else: ?>
<div class="table-wrap">
<table class="table">
  <thead><tr><th>Nama</th><th>Email</th><th>Sejak</th><th>Aksi</th></tr></thead>
  <tbody>
  <?php foreach ($daftar as $k): ?>
    <tr>
      <td><?= e($k['nama']) ?></td><td><?= e($k['email']) ?></td><td><?= e(format_tanggal($k['created_at'])) ?></td>
      <td>
        <form method="post" class="inline" data-confirm="Hapus <?= e($k['nama']) ?> dari kolaborator?">
          <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$id ?>"><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="user_id" value="<?= (int)$k['id'] ?>">
          <button class="btn btn-sm btn-danger" type="submit">Hapus</button>
        </form>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
</div>
<?php endif; ?>
<p><a class="btn btn-light" href="album.php?id=<?= (int)$id ?>">← Kembali ke album</a></p>
<?php include __DIR__ . '/includes/footer.php'; ?>
