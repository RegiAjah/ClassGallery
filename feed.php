<?php
// Feed aktivitas terbaru seluruh kelas
require_once __DIR__ . '/includes/auth.php';
$user = require_login();
$hal  = max(1, (int)($_GET['hal'] ?? 1));
$per  = 20;

$total = (int)db()->query('SELECT COUNT(*) FROM activities')->fetchColumn();
$st = db()->query('SELECT ac.*, u.nama, a.nama_album, p.nama_file_asli, p.keterangan
                   FROM activities ac
                   JOIN users u ON u.id = ac.user_id
                   LEFT JOIN albums a ON a.id = ac.album_id
                   LEFT JOIN photos p ON p.id = ac.photo_id
                   ORDER BY ac.id DESC LIMIT ' . (int)$per . ' OFFSET ' . (int)(($hal - 1) * $per));
$items = $st->fetchAll();

function waktu_lalu(string $waktu): string
{
    $d = time() - strtotime($waktu);
    if ($d < 60) return 'baru saja';
    if ($d < 3600) return floor($d / 60) . ' menit lalu';
    if ($d < 86400) return floor($d / 3600) . ' jam lalu';
    if ($d < 7 * 86400) return floor($d / 86400) . ' hari lalu';
    return date('d-m-Y', strtotime($waktu));
}

$judul = 'Aktivitas';
include __DIR__ . '/includes/header.php';
?>
<h1>📰 Aktivitas Terbaru</h1>
<?php if (!$items): ?>
  <p class="empty">Belum ada aktivitas.</p>
<?php else: ?>
<ul class="feed">
  <?php foreach ($items as $a):
      $album = $a['album_id'] ? '<a href="album.php?id=' . (int)$a['album_id'] . '">' . e($a['nama_album']) . '</a>' : 'sebuah album';
      $foto  = $a['photo_id'] ? '<a href="foto.php?id=' . (int)$a['photo_id'] . '">foto</a>' : 'sebuah foto';
      $siapa = '<strong>' . e($a['nama']) . '</strong>';
      switch ($a['jenis']) {
          case 'album_baru':  $teks = "$siapa membuat album $album"; $ikon = '📁'; break;
          case 'upload':      $teks = "$siapa mengunggah " . e($a['detail']) . " ke album $album"; $ikon = '📷'; break;
          case 'komentar':    $teks = "$siapa mengomentari $foto di album $album: <em>“" . e($a['detail']) . "”</em>"; $ikon = '💬'; break;
          case 'like':        $teks = "$siapa menyukai $foto di album $album"; $ikon = '❤️'; break;
          case 'tag':         $teks = "$siapa menandai <strong>" . e($a['detail']) . "</strong> di $foto pada album $album"; $ikon = '🏷️'; break;
          case 'kolaborator': $teks = "$siapa menambahkan <strong>" . e($a['detail']) . "</strong> sebagai kolaborator album $album"; $ikon = '🤝'; break;
          default:            $teks = "$siapa melakukan aktivitas"; $ikon = '•';
      }
  ?>
  <li>
    <span class="ikon"><?= $ikon ?></span>
    <div><?= $teks ?><br><span class="meta"><?= e(waktu_lalu($a['created_at'])) ?></span></div>
    <?php if ($a['photo_id']): ?><a href="foto.php?id=<?= (int)$a['photo_id'] ?>"><img class="mini" src="image.php?id=<?= (int)$a['photo_id'] ?>&amp;thumb=1" alt="" loading="lazy"></a><?php endif; ?>
  </li>
  <?php endforeach; ?>
</ul>
<?= render_paging($total, $per, $hal) ?>
<?php endif; ?>
<?php include __DIR__ . '/includes/footer.php'; ?>
