<?php
require_once __DIR__ . '/includes/auth.php';
if (current_user()) redirect('dashboard.php');

$error = '';
$email = '';
if (isset($_GET['logout']) && $_SERVER['REQUEST_METHOD'] === 'GET') flash('success', 'Anda sudah logout.');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $email = trim($_POST['email'] ?? '');
    $pass  = (string)($_POST['password'] ?? '');

    if (login_diblokir($email)) {
        $error = 'Terlalu banyak percobaan login yang gagal. Coba lagi sekitar 15 menit.';
    } else {
        $st = db()->prepare('SELECT id, password FROM users WHERE email = ?');
        $st->execute([$email]);
        $u = $st->fetch();
        if ($u && password_verify($pass, $u['password'])) {
            hapus_login_gagal($email);
            login_user((int)$u['id']);
            redirect('dashboard.php');
        }
        catat_login_gagal($email);
        $error = 'Email atau password salah.';   // pesan sengaja umum
    }
}
$judul = 'Login'; $tanpa_nav = true;
include __DIR__ . '/includes/header.php';
?>
<div class="auth-box">
  <h1>📷 ClassGallery</h1>
  <p class="muted center">Galeri dokumentasi kegiatan kelas</p>
  <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
  <form method="post" action="login.php" class="form">
    <?= csrf_field() ?>
    <label>Email <input type="email" name="email" value="<?= e($email) ?>" required autofocus></label>
    <label>Password <input type="password" name="password" required></label>
    <button class="btn" type="submit">Login</button>
  </form>
  <p class="center">Belum punya akun? <a href="register.php">Daftar</a></p>
  <p class="center"><a href="lupa_password.php">Lupa password?</a></p>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
