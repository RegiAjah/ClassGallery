<?php
// Daftar pengguna + reset password oleh admin (pengganti "lupa password" tanpa email)
require_once __DIR__ . '/includes/auth.php';
$user = require_login();
if (!is_admin($user)) { http_response_code(403); die('Akses ditolak: halaman ini khusus admin.'); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $id = (int)($_POST['id'] ?? 0);
    $st = db()->prepare('SELECT id, nama, email FROM users WHERE id = ?');
    $st->execute([$id]);
    $target = $st->fetch();

    if (!$target) {
        flash('error', 'Pengguna tidak ditemukan.');
    } elseif ((int)$target['id'] === (int)$user['id']) {
        flash('error', 'Untuk akun Anda sendiri, gunakan menu Profil > Ganti Password.');
    } else {
        $sementara = bin2hex(random_bytes(5));          // 10 karakter acak
        db()->prepare('UPDATE users SET password = ? WHERE id = ?')->execute([password_hash($sementara, PASSWORD_DEFAULT), $id]);
        hapus_login_gagal($target['email']);            // buka blokir percobaan login
        flash('success', 'Password sementara untuk ' . $target['nama'] . ': ' . $sementara
            . ' (hanya ditampilkan sekali). Berikan ke pengguna dan minta segera menggantinya di menu Profil.');
    }
    redirect('admin_users.php');
}

$users = db()->query('SELECT u.id, u.nama, u.email, u.role, u.created_at, COUNT(a.id) AS album
                      FROM users u LEFT JOIN albums a ON a.user_id = u.id
                      GROUP BY u.id, u.nama, u.email, u.role, u.created_at ORDER BY u.id')->fetchAll();

$judul = 'Pengguna';
include __DIR__ . '/includes/header.php';
?>
<h1>Pengguna</h1>
<p class="muted">Jika ada pengguna yang lupa password, klik <strong>Reset Password</strong> untuk membuat password sementara.</p>
<div class="table-wrap">
<table class="table">
  <thead><tr><th>Nama</th><th>Email</th><th>Peran</th><th>Album</th><th>Bergabung</th><th>Aksi</th></tr></thead>
  <tbody>
  <?php foreach ($users as $u): ?>
    <tr>
      <td><?= e($u['nama']) ?></td>
      <td><?= e($u['email']) ?></td>
      <td><?= $u['role'] === 'admin' ? '<span class="badge">Admin</span>' : 'Pengguna' ?></td>
      <td><?= (int)$u['album'] ?></td>
      <td><?= e(format_tanggal($u['created_at'])) ?></td>
      <td>
        <?php if ((int)$u['id'] === (int)$user['id']): ?>
          <span class="muted">Anda</span>
        <?php else: ?>
          <form method="post" class="inline" data-confirm="Buat password sementara baru untuk <?= e($u['nama']) ?>? Password lama tidak berlaku lagi.">
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
            <button class="btn btn-sm btn-light" type="submit">Reset Password</button>
          </form>
        <?php endif; ?>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
