<?php
require_once __DIR__ . '/includes/auth.php';
$user = require_login();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $aksi = $_POST['aksi'] ?? '';

    if ($aksi === 'profil') {
        $nama  = trim($_POST['nama'] ?? '');
        $email = trim($_POST['email'] ?? '');
        if (mb_strlen($nama) < 2 || mb_strlen($nama) > 100) $errors[] = 'Nama harus 2-100 karakter.';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 150) $errors[] = 'Format email tidak valid.';
        if (!$errors) {
            $cek = db()->prepare('SELECT id FROM users WHERE email = ? AND id <> ?');
            $cek->execute([$email, $user['id']]);
            if ($cek->fetch()) {
                $errors[] = 'Email sudah dipakai akun lain.';
            } else {
                db()->prepare('UPDATE users SET nama = ?, email = ? WHERE id = ?')->execute([$nama, $email, $user['id']]);
                flash('success', 'Profil diperbarui.');
                redirect('profile.php');
            }
        }
    } elseif ($aksi === 'kode') {
        $pw = (string)($_POST['password_kode'] ?? '');
        $st = db()->prepare('SELECT password FROM users WHERE id = ?');
        $st->execute([$user['id']]);
        if (!password_verify($pw, (string)$st->fetchColumn())) {
            $errors[] = 'Password salah, kode pemulihan tidak dibuat.';
        } else {
            $kode = simpan_kode_pemulihan((int)$user['id']);
            flash('success', 'KODE PEMULIHAN baru Anda: ' . $kode . ' — catat dan simpan! Hanya tampil sekali; kode lama tidak berlaku lagi.');
            redirect('profile.php');
        }
    } elseif ($aksi === 'password') {
        $lama = (string)($_POST['password_lama'] ?? '');
        $baru = (string)($_POST['password_baru'] ?? '');
        $ulang = (string)($_POST['password_ulang'] ?? '');
        $st = db()->prepare('SELECT password FROM users WHERE id = ?');
        $st->execute([$user['id']]);
        if (!password_verify($lama, (string)$st->fetchColumn())) $errors[] = 'Password lama salah.';
        if (strlen($baru) < 8) $errors[] = 'Password baru minimal 8 karakter.';
        if ($baru !== $ulang) $errors[] = 'Konfirmasi password baru tidak sama.';
        if (!$errors) {
            db()->prepare('UPDATE users SET password = ? WHERE id = ?')->execute([password_hash($baru, PASSWORD_DEFAULT), $user['id']]);
            session_regenerate_id(true);
            flash('success', 'Password berhasil diganti.');
            redirect('profile.php');
        }
    }
}

$st = db()->prepare('SELECT COUNT(DISTINCT a.id) AS album, COUNT(p.id) AS foto,
                            COALESCE(SUM(p.ukuran_awal),0) AS awal, COALESCE(SUM(p.ukuran_akhir),0) AS akhir
                     FROM albums a LEFT JOIN photos p ON p.album_id = a.id WHERE a.user_id = ?');
$st->execute([$user['id']]);
$s = $st->fetch();

$judul = 'Profil';
include __DIR__ . '/includes/header.php';
?>
<h1>Profil</h1>
<?php foreach ($errors as $er): ?><div class="alert alert-error"><?= e($er) ?></div><?php endforeach; ?>

<div class="stats">
  <div class="stat"><strong><?= (int)$s['album'] ?></strong><span>Album</span></div>
  <div class="stat"><strong><?= (int)$s['foto'] ?></strong><span>Foto</span></div>
  <div class="stat"><strong><?= e(format_bytes((int)$s['awal'])) ?></strong><span>Total ukuran awal</span></div>
  <div class="stat"><strong><?= e(format_bytes((int)$s['akhir'])) ?></strong><span>Total setelah proses</span></div>
</div>
<?php if ((int)$s['awal'] > 0): ?><p>Kompresi keseluruhan: <strong><?= e(label_kompresi((int)$s['awal'], (int)$s['akhir'])) ?></strong></p><?php endif; ?>

<div class="two-col">
  <form method="post" class="form panel">
    <h2>Data Akun</h2>
    <?= csrf_field() ?><input type="hidden" name="aksi" value="profil">
    <p class="muted">Peran: <strong><?= is_admin($user) ? 'Admin (dapat menghapus konten pengguna lain)' : 'Pengguna' ?></strong> &middot; Bergabung <?= e(format_tanggal($user['created_at'])) ?></p>
    <label>Nama <input type="text" name="nama" value="<?= e($user['nama']) ?>" required maxlength="100"></label>
    <label>Email <input type="email" name="email" value="<?= e($user['email']) ?>" required maxlength="150"></label>
    <button class="btn" type="submit">Simpan Profil</button>
  </form>

  <form method="post" class="form panel">
    <h2>Ganti Password</h2>
    <?= csrf_field() ?><input type="hidden" name="aksi" value="password">
    <label>Password lama <input type="password" name="password_lama" required></label>
    <label>Password baru (min. 8 karakter) <input type="password" name="password_baru" required minlength="8"></label>
    <label>Ulangi password baru <input type="password" name="password_ulang" required minlength="8"></label>
    <button class="btn" type="submit">Ganti Password</button>
  </form>

  <form method="post" class="form panel">
    <h2>Kode Pemulihan</h2>
    <?= csrf_field() ?><input type="hidden" name="aksi" value="kode">
    <p class="muted">Dipakai di halaman <em>Lupa password</em> untuk membuat password baru tanpa bantuan admin. Membuat kode baru membuat kode lama tidak berlaku.</p>
    <label>Konfirmasi dengan password Anda <input type="password" name="password_kode" required></label>
    <button class="btn" type="submit">Buat Kode Pemulihan Baru</button>
  </form>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
