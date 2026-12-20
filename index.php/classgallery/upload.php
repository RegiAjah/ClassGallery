<?php
require_once __DIR__ . '/includes/auth.php';
$user = require_login();

// Hanya album milik sendiri yang bisa diisi foto
$st = db()->prepare('SELECT id, nama_album FROM albums WHERE user_id = ? ORDER BY created_at DESC, id DESC');
$st->execute([$user['id']]);
$albumSaya = $st->fetchAll();

$pilih  = (int)($_GET['album'] ?? $_POST['album_id'] ?? 0);
$kualitasPilih = (int)($_POST['kualitas'] ?? JPEG_QUALITY);
$hasil  = [];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (empty($_POST) && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        $errors[] = 'Total ukuran upload melebihi batas server (post_max_size). Unggah lebih sedikit foto sekaligus.';
    } else {
        csrf_verify();
        $album = get_album($pilih);
        wajib_pemilik($album, $user);

        $kualitas = in_array($kualitasPilih, KUALITAS_PILIHAN, true) ? $kualitasPilih : JPEG_QUALITY;
        $wm = '';
        if (!empty($_POST['watermark'])) {
            $wm = trim((string)($_POST['wm_teks'] ?? ''));
            if ($wm === '') $wm = 'ClassGallery';
        }

        $fl = $_FILES['photos'] ?? null;
        if (!$fl || !is_array($fl['name']) || ($fl['error'][0] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            $errors[] = 'Pilih minimal satu foto.';
        } elseif (count($fl['name']) > MAX_FILE_PER_UPLOAD) {
            $errors[] = 'Maksimal ' . MAX_FILE_PER_UPLOAD . ' foto per upload.';
        } else {
            ini_set('memory_limit', '512M');
            set_time_limit(120);
            foreach ($fl['name'] as $i => $nama) {
                $hasil[] = proses_upload_foto([
                    'name' => $nama, 'tmp_name' => $fl['tmp_name'][$i], 'error' => $fl['error'][$i], 'size' => $fl['size'][$i],
                ], $pilih, ['kualitas' => $kualitas, 'watermark' => $wm]);
            }
            $ok = count(array_filter($hasil, fn($h) => $h['ok']));
            if ($ok > 0) flash('success', "$ok dari " . count($hasil) . ' foto berhasil diunggah.');
            else flash('error', 'Tidak ada foto yang berhasil diunggah.');
        }
    }
}
$judul = 'Upload Foto';
include __DIR__ . '/includes/header.php';
?>
<h1>Upload Foto</h1>
<?php foreach ($errors as $er): ?><div class="alert alert-error"><?= e($er) ?></div><?php endforeach; ?>

<?php if (!$albumSaya): ?>
  <p class="empty">Anda belum punya album. <a href="create_album.php">Buat album dulu</a>.</p>
<?php else: ?>
<form method="post" enctype="multipart/form-data" class="form panel" id="form-upload">
  <?= csrf_field() ?>
  <label>Album tujuan
    <select name="album_id" required>
      <?php foreach ($albumSaya as $a): ?>
        <option value="<?= (int)$a['id'] ?>" <?= (int)$a['id'] === $pilih ? 'selected' : '' ?>><?= e($a['nama_album']) ?></option>
      <?php endforeach; ?>
    </select>
  </label>
  <label>Pilih foto (JPG, PNG, WebP &middot; maks. 5 MB per foto)
    <input type="file" name="photos[]" id="photos" accept="image/jpeg,image/png,image/webp" multiple required>
  </label>
  <div id="preview" class="preview"></div>

  <fieldset>
    <legend>Pengaturan pengolahan</legend>
    <label>Kualitas kompresi JPEG
      <select name="kualitas">
        <?php foreach (KUALITAS_PILIHAN as $k): ?>
          <option value="<?= $k ?>" <?= $k === (in_array($kualitasPilih, KUALITAS_PILIHAN, true) ? $kualitasPilih : JPEG_QUALITY) ? 'selected' : '' ?>><?= $k ?><?= $k === JPEG_QUALITY ? ' (bawaan)' : '' ?><?= $k < 70 ? ' - kecil, kualitas turun' : ($k > 85 ? ' - besar, kualitas tinggi' : '') ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label class="cek"><input type="checkbox" name="watermark" value="1" id="wm-cek" <?= !empty($_POST['watermark']) ? 'checked' : '' ?>> Tambahkan watermark teks</label>
    <input type="text" name="wm_teks" id="wm-teks" maxlength="40" placeholder="Teks watermark (huruf/angka biasa), mis. ClassGallery" value="<?= e($_POST['wm_teks'] ?? '') ?>" disabled>
    <p class="muted">Foto JPEG yang tidak diubah sama sekali (tanpa resize/watermark) tetapi hasil kompresinya lebih besar akan memakai file aslinya.</p>
  </fieldset>
  <div class="actions"><button class="btn" type="submit">Upload &amp; Proses</button></div>
</form>
<?php endif; ?>

<?php if ($hasil): ?>
<h2>Hasil Pemrosesan</h2>
<div class="table-wrap">
<table class="table">
  <thead><tr><th>File</th><th>Status</th><th>Sebelum</th><th>Sesudah</th><th>Kompresi</th><th>Dimensi</th><th>Catatan</th></tr></thead>
  <tbody>
  <?php foreach ($hasil as $h): ?>
    <tr>
      <td><?= e($h['nama_asli']) ?></td>
      <?php if ($h['ok']): ?>
        <td class="ok">Berhasil</td>
        <td><?= e(format_bytes($h['awal'])) ?> (<?= (int)$h['awal'] ?> B)</td>
        <td><?= e(format_bytes($h['akhir'])) ?> (<?= (int)$h['akhir'] ?> B)</td>
        <td><?= e(label_kompresi($h['awal'], $h['akhir'])) ?></td>
        <td><?= (int)$h['lebar'] ?> × <?= (int)$h['tinggi'] ?> px</td>
        <td>Kualitas <?= (int)$h['kualitas'] ?><?= $h['watermark'] ? ', watermark' : '' ?><?= $h['pakai_asli'] ? ', file asli dipakai' : '' ?></td>
      <?php else: ?>
        <td class="bad" colspan="6">Ditolak: <?= e($h['pesan']) ?></td>
      <?php endif; ?>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
</div>
<p><a class="btn" href="album.php?id=<?= (int)$pilih ?>">Lihat Album</a></p>
<?php endif; ?>
<?php include __DIR__ . '/includes/footer.php'; ?>
