<?php
require_once __DIR__ . '/includes/auth.php';
if (current_user()) redirect('dashboard.php');

$errors = [];
$nama = $email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $nama  = trim($_POST['nama'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $pass  = (string)($_POST['password'] ?? '');
    $pass2 = (string)($_POST['password2'] ?? '');

    if (mb_strlen($nama) < 2 || mb_strlen($nama) > 100) $errors[] = 'Nama harus 2-100 karakter.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 150) $errors[] = 'Format email tidak valid.';
    if (strlen($pass) < 8) $errors[] = 'Password minimal 8 karakter.';
    if ($pass !== $pass2) $errors[] = 'Konfirmasi password tidak sama.';

    if (!$errors) {
        $cek = db()->prepare('SELECT id FROM users WHERE email = ?');
        $cek->execute([$email]);
        if ($cek->fetch()) {
            $errors[] = 'Email sudah terdaftar.';
        } else {
            try {
                // Pendaftar pertama otomatis menjadi admin (mis. ketua kelas)
                $pertama = (int)db()->query('SELECT COUNT(*) FROM users')->fetchColumn() === 0;
                $st = db()->prepare('INSERT INTO users (nama, email, password, role) VALUES (?, ?, ?, ?)');
                $st->execute([$nama, $email, password_hash($pass, PASSWORD_DEFAULT), $pertama ? 'admin' : 'user']);
                $kodePulih = simpan_kode_pemulihan((int)db()->lastInsertId());
                flash('success', 'Registrasi berhasil' . ($pertama ? ' (Anda admin pertama)' : '') . '. Silakan login.');
                flash('success', 'KODE PEMULIHAN Anda: ' . $kodePulih . ' — catat dan simpan! Kode ini hanya tampil sekali dan dipakai bila Anda lupa password.');
                redirect('login.php');
            } catch (PDOException $ex) {
                $errors[] = 'Gagal membuat akun (email mungkin sudah dipakai).';
            }
        }
    }
}
$judul = 'Daftar'; $tanpa_nav = true;
include __DIR__ . '/includes/header.php';
?>
<div class="auth-box">
  <h1>Buat Akun</h1>
  <?php foreach ($errors as $er): ?><div class="alert alert-error"><?= e($er) ?></div><?php endforeach; ?>
  <form method="post" class="form">
    <?= csrf_field() ?>
    <label>Nama <input type="text" name="nama" value="<?= e($nama) ?>" required maxlength="100"></label>
    <label>Email <input type="email" name="email" value="<?= e($email) ?>" required maxlength="150"></label>
    <label>Password (min. 8 karakter) <input type="password" name="password" required minlength="8"></label>
    <label>Ulangi Password <input type="password" name="password2" required minlength="8"></label>
    <button class="btn" type="submit">Daftar</button>
  </form>
  <p class="center">Sudah punya akun? <a href="login.php">Login</a></p>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
