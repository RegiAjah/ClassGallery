<?php
// Variabel yang dipakai: $judul (string), $tanpa_nav (bool, opsional)
$user_nav = empty($tanpa_nav) ? current_user() : null;
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($judul ?? 'ClassGallery') ?> - ClassGallery</title>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Caveat:wght@600&amp;display=swap">
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<?php if ($user_nav): ?>
<header class="topbar">
  <div class="container bar">
    <a class="brand" href="dashboard.php">📷 ClassGallery</a>
    <nav>
      <a href="dashboard.php">Dashboard</a>
      <a href="create_album.php">Buat Album</a>
      <a href="upload.php">Upload Foto</a>
      <a href="feed.php">Aktivitas</a>
      <a href="populer.php">Populer</a>
      <a href="favorit.php">Favorit</a>
      <a href="statistik.php">Statistik</a>
      <?php if (is_admin($user_nav)): ?><a href="admin_users.php">Pengguna</a><?php endif; ?>
      <a href="profile.php">Profil<?= is_admin($user_nav) ? ' <span class="badge">Admin</span>' : '' ?></a>
      <form method="post" action="logout.php" class="inline">
        <?= csrf_field() ?>
        <button type="submit" class="link-btn">Logout</button>
      </form>
    </nav>
  </div>
</header>
<?php endif; ?>
<main class="container">
<?php foreach (get_flash() as $f): ?>
  <div class="alert alert-<?= e($f['type']) ?>"><?= e($f['msg']) ?></div>
<?php endforeach; ?>
