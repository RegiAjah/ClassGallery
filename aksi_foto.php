<?php
// Semua aksi sosial pada foto: like, favorit, komentar, hapus komentar, tag, hapus tag (POST + CSRF)
require_once __DIR__ . '/includes/auth.php';
$user = require_login();
wajib_post();
$uid  = (int)$user['id'];
$aksi = (string)($_POST['aksi'] ?? '');

function ke_halaman(array $foto): void
{
    $dari  = (string)($_POST['dari'] ?? '');
    $tetap = ['favorit' => 'favorit.php', 'populer' => 'populer.php', 'foto_saya' => 'foto_saya.php', 'dashboard' => 'dashboard.php'];
    if (isset($tetap[$dari])) redirect($tetap[$dari]);
    if ($dari === 'album') redirect('album.php?id=' . (int)$foto['album_id'] . '&hal=' . max(1, (int)($_POST['hal'] ?? 1)) . '#f' . (int)$foto['id']);
    redirect('foto.php?id=' . (int)$foto['id']);
}

function foto_by_id(int $id): array
{
    $st = db()->prepare('SELECT * FROM photos WHERE id = ?');
    $st->execute([$id]);
    $f = $st->fetch();
    if (!$f) { http_response_code(404); die('Foto tidak ditemukan.'); }
    return $f;
}

if ($aksi === 'hapus_komentar') {
    $st = db()->prepare('SELECT id, user_id, photo_id FROM photo_comments WHERE id = ?');
    $st->execute([(int)($_POST['komentar_id'] ?? 0)]);
    $k = $st->fetch();
    if (!$k) { http_response_code(404); die('Komentar tidak ditemukan.'); }
    $foto  = foto_by_id((int)$k['photo_id']);
    $album = get_album((int)$foto['album_id']);
    if ((int)$k['user_id'] !== $uid && !is_owner($album, $user) && !is_admin($user)) { http_response_code(403); die('Akses ditolak.'); }
    db()->prepare('DELETE FROM photo_comments WHERE id = ?')->execute([$k['id']]);
    flash('success', 'Komentar dihapus.');
    ke_halaman($foto);
}

$foto  = foto_by_id((int)($_POST['id'] ?? 0));
$fid   = (int)$foto['id'];
$album = get_album((int)$foto['album_id']);
$aid   = (int)$foto['album_id'];

switch ($aksi) {
    case 'like':
        $del = db()->prepare('DELETE FROM photo_likes WHERE user_id = ? AND photo_id = ?');
        $del->execute([$uid, $fid]);
        if ($del->rowCount() === 0) {
            db()->prepare('INSERT IGNORE INTO photo_likes (user_id, photo_id) VALUES (?, ?)')->execute([$uid, $fid]);
            catat_aktivitas($uid, 'like', $aid, $fid);
        } else {   // batal like: hapus juga catatan aktivitasnya agar feed tidak penuh
            db()->prepare("DELETE FROM activities WHERE user_id = ? AND photo_id = ? AND jenis = 'like'")->execute([$uid, $fid]);
        }
        break;

    case 'favorit':
        $del = db()->prepare('DELETE FROM photo_favorites WHERE user_id = ? AND photo_id = ?');
        $del->execute([$uid, $fid]);
        if ($del->rowCount() === 0) {
            db()->prepare('INSERT IGNORE INTO photo_favorites (user_id, photo_id) VALUES (?, ?)')->execute([$uid, $fid]);
            flash('success', 'Ditambahkan ke favorit.');
        } else {
            flash('success', 'Dihapus dari favorit.');
        }
        break;

    case 'komentar':
        $isi = trim((string)($_POST['isi'] ?? ''));
        if ($isi === '' || mb_strlen($isi) > 500) {
            flash('error', 'Komentar harus 1-500 karakter.');
        } else {
            db()->prepare('INSERT INTO photo_comments (photo_id, user_id, isi) VALUES (?, ?, ?)')->execute([$fid, $uid, $isi]);
            catat_aktivitas($uid, 'komentar', $aid, $fid, mb_strimwidth($isi, 0, 120, '...'));
            flash('success', 'Komentar terkirim.');
        }
        break;

    case 'tag':
        if (!boleh_edit_foto($album, $foto, $user)) { http_response_code(403); die('Hanya pemilik album atau pengunggah foto yang boleh menandai orang.'); }
        $st = db()->prepare('SELECT id, nama FROM users WHERE id = ?');
        $st->execute([(int)($_POST['tagged_user_id'] ?? 0)]);
        $target = $st->fetch();
        if (!$target) { flash('error', 'Pengguna tidak ditemukan.'); break; }
        $ins = db()->prepare('INSERT IGNORE INTO photo_tags (photo_id, tagged_user_id, tagged_by) VALUES (?, ?, ?)');
        $ins->execute([$fid, $target['id'], $uid]);
        if ($ins->rowCount() > 0) {
            catat_aktivitas($uid, 'tag', $aid, $fid, $target['nama']);
            flash('success', $target['nama'] . ' ditandai.');
        } else {
            flash('error', 'Orang ini sudah ditandai di foto ini.');
        }
        break;

    case 'hapus_tag':
        $target = (int)($_POST['tagged_user_id'] ?? 0);
        if (!boleh_edit_foto($album, $foto, $user) && $target !== $uid) { http_response_code(403); die('Akses ditolak.'); }
        db()->prepare('DELETE FROM photo_tags WHERE photo_id = ? AND tagged_user_id = ?')->execute([$fid, $target]);
        flash('success', 'Tag dihapus.');
        break;

    default:
        http_response_code(400);
        die('Aksi tidak dikenal.');
}
ke_halaman($foto);
