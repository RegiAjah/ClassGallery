<?php
// Lupa password tanpa email: email + kode pemulihan (dibuat saat registrasi / di Profil)
require_once __DIR__ . '/includes/auth.php';
if (current_user()) redirect('profile.php');

$errors = [];
$email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $email = trim($_POST['email'] ?? '');
    $kode  = (string)($_POST['kode'] ?? '');
    $baru  = (string)($_POST['password_baru'] ?? '');
    $ulang = (string)($_POST['password_ulang'] ?? '');
    $kunci = 'reset:' . $email;                       // hitungan percobaan terpisah dari login

    if (login_diblokir($kunci)) {
        $errors[] = 'Terlalu banyak percobaan. Coba lagi sekitar 15 menit.';
    } else {
        if (strlen($baru) < 8) $errors[] = 'Password baru minimal 8 karakter.';
        if ($baru !== $ulang) $errors[] = 'Konfirmasi password baru tidak sama.';
        if (!$errors) {
            $st = db()->prepare('SELECT id, kode_pemulihan FROM users WHERE email = ?');
            $st->execute([$email]);
            $u = $st->fetch();
            if ($u && $u['kode_pemulihan'] && password_verify(normalisasi_kode($kode), $u['kode_pemulihan'])) {
                db()->prepare('UPDATE users SET password = ? WHERE id = ?')->execute([password_hash($baru, PASSWORD_DEFAULT), $u['id']]);
                $kodeBaru = simpan_kode_pemulihan((int)$u['id']);   // kode sekali pakai: ganti dengan yang baru
                hapus_login_gagal($kunci);
                hapus_login_gagal($email);
                flash('success', 'Password berhasil diganti. Silakan login.');
                flash('success', 'KODE PEMULIHAN BARU Anda: ' . $kodeBaru . ' — kode lama sudah tidak berlaku. Catat dan simpan!');
                redirect('login.php');
            }
            catat_login_gagal($kunci);
            $errors[] = 'Email atau kode pemulihan salah.';   // pesan sengaja umum
        }
    }
}
$judul = 'Lupa Password'; $tanpa_nav = true;
include __DIR__ . '/includes/header.php';
?>
<div class="auth-box">
  <h1>Lupa Password</h1>
  <p class="muted">Masukkan email dan <strong>kode pemulihan</strong> yang Anda dapat saat mendaftar (atau dibuat di menu Profil).</p>
  <?php foreach ($errors as $er): ?><div class="alert alert-error"><?= e($er) ?></div><?php endforeach; ?>
  <form method="post" class="form">
    <?= csrf_field() ?>
    <label>Email <input type="email" name="email" value="<?= e($email) ?>" required autofocus></label>
    <label>Kode pemulihan <input type="text" name="kode" placeholder="XXXX-XXXX-XXXX" required autocomplete="off"></label>
    <label>Password baru (min. 8 karakter) <input type="password" name="password_baru" required minlength="8"></label>
    <label>Ulangi password baru <input type="password" name="password_ulang" required minlength="8"></label>
    <button class="btn" type="submit">Ganti Password</button>
  </form>
  <p class="center muted">Tidak punya kode? Minta admin kelas mereset lewat menu <strong>Pengguna</strong>.</p>
  <p class="center"><a href="login.php">← Kembali ke login</a></p>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
