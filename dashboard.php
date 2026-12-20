<?php
require_once __DIR__ . '/includes/auth.php';
$user = require_login();

// --- Pencarian, filter, urutan, pagination (semua pakai prepared statement) ---
$q      = trim($_GET['q'] ?? '');
$dari   = trim($_GET['dari'] ?? '');
$sampai = trim($_GET['sampai'] ?? '');
$urut   = $_GET['urut'] ?? 'terbaru';
$milik  = !empty($_GET['milik']);
$hal    = max(1, (int)($_GET['hal'] ?? 1));
$opsiUrut = [
    'terbaru'  => ['Terbaru dibuat',           'a.created_at DESC, a.id DESC'],
    'tgl_desc' => ['Tanggal kegiatan terbaru', 'a.tanggal_kegiatan DESC, a.id DESC'],
    'tgl_asc'  => ['Tanggal kegiatan terlama', 'a.tanggal_kegiatan ASC, a.id ASC'],
    'nama'     => ['Nama A-Z',                 'a.nama_album ASC'],
];
if (!isset($opsiUrut[$urut])) $urut = 'terbaru';

$where = []; $params = [];
if ($q !== '')              { $where[] = 'a.nama_album LIKE ?'; $params[] = '%' . addcslashes($q, '%_\\') . '%'; }
if (tanggal_valid($dari))   { $where[] = 'a.tanggal_kegiatan >= ?'; $params[] = $dari; }
if (tanggal_valid($sampai)) { $where[] = 'a.tanggal_kegiatan <= ?'; $params[] = $sampai; }
if ($milik)                 { $where[] = 'a.user_id = ?'; $params[] = $user['id']; }
$whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';

$cnt = db()->prepare('SELECT COUNT(*) FROM albums a' . $whereSql);
$cnt->execute($params);
$totalHasil = (int)$cnt->fetchColumn();
$offset = ($hal - 1) * PER_HALAMAN;

$sql = 'SELECT a.*, u.nama AS pemilik,
          (SELECT COUNT(*) FROM photos p WHERE p.album_id = a.id) AS jumlah_foto,
          COALESCE(a.cover_photo_id, (SELECT MIN(p2.id) FROM photos p2 WHERE p2.album_id = a.id)) AS sampul_id
        FROM albums a JOIN users u ON u.id = a.user_id' . $whereSql
     . ' ORDER BY ' . $opsiUrut[$urut][1]
     . ' LIMIT ' . (int)PER_HALAMAN . ' OFFSET ' . (int)$offset;
$st = db()->prepare($sql);
$st->execute($params);
$albums = $st->fetchAll();

$total = db()->query('SELECT (SELECT COUNT(*) FROM albums) AS album, COUNT(*) AS foto,
                             COALESCE(SUM(ukuran_awal),0) AS awal, COALESCE(SUM(ukuran_akhir),0) AS akhir FROM photos')->fetch();

$populer = db()->query('SELECT p.id, p.nama_file_asli, p.keterangan,
                               (SELECT COUNT(*) FROM photo_likes l WHERE l.photo_id = p.id) AS n_like
                        FROM photos p ORDER BY n_like DESC, p.id DESC LIMIT 4')->fetchAll();
$populer = array_filter($populer, fn($p) => (int)$p['n_like'] > 0);

$linkQuery = array_filter(['q' => $q, 'dari' => $dari, 'sampai' => $sampai, 'urut' => $urut, 'milik' => $milik ? 1 : ''],
                          fn($v) => $v !== '' && $v !== null);

$judul = 'Dashboard';
include __DIR__ . '/includes/header.php';
?>
<h1>Halo, <?= e($user['nama']) ?> 👋</h1>
<div class="stats">
  <div class="stat"><strong><?= (int)$total['album'] ?></strong><span>Album</span></div>
  <div class="stat"><strong><?= (int)$total['foto'] ?></strong><span>Foto</span></div>
  <?php if ((int)$total['foto'] > 0): ?>
  <div class="stat"><strong><?= e(format_bytes((int)$total['awal'])) ?> → <?= e(format_bytes((int)$total['akhir'])) ?></strong><span><?= e(label_kompresi((int)$total['awal'], (int)$total['akhir'])) ?> · <a href="statistik.php">detail</a></span></div>
  <?php endif; ?>
  <a class="btn" href="create_album.php">+ Buat Album Baru</a>
</div>

<?php if ($populer): ?>
<h2>🔥 Foto Terpopuler</h2>
<div class="strip">
  <?php foreach ($populer as $p): ?>
    <a href="foto.php?id=<?= (int)$p['id'] ?>" class="strip-item" title="<?= e(judul_foto($p)) ?>">
      <img src="image.php?id=<?= (int)$p['id'] ?>&amp;thumb=1" alt="<?= e(judul_foto($p)) ?>" loading="lazy"><span>❤ <?= (int)$p['n_like'] ?></span>
    </a>
  <?php endforeach; ?>
  <a class="btn btn-light" href="populer.php">Lihat semua</a>
</div>
<?php endif; ?>

<form method="get" class="filter">
  <input type="search" name="q" placeholder="Cari nama album..." value="<?= e($q) ?>">
  <label>Dari <input type="date" name="dari" value="<?= e($dari) ?>"></label>
  <label>Sampai <input type="date" name="sampai" value="<?= e($sampai) ?>"></label>
  <select name="urut">
    <?php foreach ($opsiUrut as $k => $o): ?>
      <option value="<?= e($k) ?>" <?= $k === $urut ? 'selected' : '' ?>><?= e($o[0]) ?></option>
    <?php endforeach; ?>
  </select>
  <label class="cek"><input type="checkbox" name="milik" value="1" <?= $milik ? 'checked' : '' ?>> Album saya</label>
  <button class="btn" type="submit">Cari</button>
  <a class="btn btn-light" href="dashboard.php">Reset</a>
</form>

<?php if (!$albums): ?>
  <p class="empty">Belum ada album yang cocok. <a href="create_album.php">Buat album pertama</a>.</p>
<?php else: ?>
<div class="grid albums">
  <?php foreach ($albums as $a): ?>
  <article class="card">
    <a href="album.php?id=<?= (int)$a['id'] ?>" class="cover">
      <?php if ($a['sampul_id']): ?>
        <img src="image.php?id=<?= (int)$a['sampul_id'] ?>&amp;thumb=1" alt="Sampul <?= e($a['nama_album']) ?>" loading="lazy">
      <?php else: ?><span class="noimg">Belum ada foto</span><?php endif; ?>
    </a>
    <div class="card-body">
      <h3><?= e($a['nama_album']) ?></h3>
      <p class="meta">📅 <?= e(format_tanggal($a['tanggal_kegiatan'])) ?> &middot; 🖼️ <?= (int)$a['jumlah_foto'] ?> foto</p>
      <p class="meta">Oleh <?= e($a['pemilik']) ?></p>
      <p><?= e(mb_strimwidth($a['deskripsi'], 0, 90, '...')) ?></p>
      <a class="btn btn-sm" href="album.php?id=<?= (int)$a['id'] ?>">Buka Album</a>
    </div>
  </article>
  <?php endforeach; ?>
</div>
<?= render_paging($totalHasil, PER_HALAMAN, $hal, $linkQuery) ?>
<?php endif; ?>
<?php include __DIR__ . '/includes/footer.php'; ?>
