<?php
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}
require_once __DIR__ . '/../config/database.php';

define('UPLOAD_DIR', __DIR__ . '/../uploads/photos/');
define('THUMB_DIR',  __DIR__ . '/../uploads/thumbs/');
define('ORIG_DIR',   __DIR__ . '/../uploads/originals/');
define('MAX_UPLOAD_BYTES', 5 * 1024 * 1024);   // 5 MB per foto
define('MAX_SISI', 1920);                       // sisi terpanjang hasil resize
define('THUMB_SISI', 400);
define('JPEG_QUALITY', 80);                     // kualitas bawaan
define('KUALITAS_PILIHAN', [50, 60, 70, 80, 90, 95]);
define('MAX_PIXEL', 25000000);                  // batasi 25 MP agar memori aman
define('MAX_FILE_PER_UPLOAD', 20);
define('SIMPAN_ASLI', true);                    // simpan salinan file asli (untuk fitur perbandingan)
define('PER_HALAMAN', 12);                      // jumlah item per halaman (pagination)
define('EKSTENSI_MIME', ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp']);

/* ---------- Umum ---------- */
function e($s): string { return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function redirect(string $url): void { header('Location: ' . $url); exit; }
function flash(string $type, string $msg): void { $_SESSION['flash'][] = ['type' => $type, 'msg' => $msg]; }
function get_flash(): array { $f = $_SESSION['flash'] ?? []; unset($_SESSION['flash']); return $f; }

function format_bytes(int $b): string
{
    if ($b >= 1048576) return number_format($b / 1048576, 2) . ' MB';
    if ($b >= 1024)    return number_format($b / 1024, 1) . ' KB';
    return $b . ' B';
}

function format_tanggal(string $tgl): string
{
    $bulan = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $t = strtotime($tgl);
    return date('j', $t) . ' ' . $bulan[(int)date('n', $t)] . ' ' . date('Y', $t);
}

function tanggal_valid(string $tgl): bool
{
    $d = DateTime::createFromFormat('Y-m-d', $tgl);
    return $d && $d->format('Y-m-d') === $tgl;
}

// Pagination: tautan halaman dengan mempertahankan parameter GET lain
function render_paging(int $total, int $perHal, int $hal, array $query = []): string
{
    $jumlah = (int)ceil($total / $perHal);
    if ($jumlah <= 1) return '';
    $html = '<div class="pager">';
    $tampil = [];
    for ($i = 1; $i <= $jumlah; $i++) {
        if ($i === 1 || $i === $jumlah || abs($i - $hal) <= 2) $tampil[] = $i;
    }
    $prev = 0;
    foreach ($tampil as $i) {
        if ($prev && $i - $prev > 1) $html .= '<span class="gap">…</span>';
        $q = http_build_query(array_merge($query, ['hal' => $i]));
        $html .= $i === $hal ? '<span class="cur">' . $i . '</span>' : '<a href="?' . e($q) . '">' . $i . '</a>';
        $prev = $i;
    }
    return $html . '</div>';
}

/* ---------- Kompresi: ((awal - akhir) / awal) x 100% ---------- */
function persen_kompresi(int $awal, int $akhir): float
{
    return $awal > 0 ? (($awal - $akhir) / $awal) * 100 : 0.0;
}

function label_kompresi(int $awal, int $akhir): string
{
    $p = persen_kompresi($awal, $akhir);
    if ($p > 0) return 'Berkurang ' . number_format($p, 1) . '%';
    if ($p == 0) return 'Tidak berubah (0%)';
    return 'Bertambah ' . number_format(abs($p), 1) . '% (tidak ada penghematan)';
}

/* ---------- Hak akses ----------
   LIHAT  : semua pengguna login boleh melihat, membandingkan, dan mengunduh album.
   UBAH   : hanya PEMILIK album (edit album, sampul, upload, keterangan foto).
   HAPUS  : pemilik, atau ADMIN (moderasi konten tidak pantas). */
function get_album(int $id): ?array
{
    $st = db()->prepare('SELECT a.*, u.nama AS pemilik FROM albums a JOIN users u ON u.id = a.user_id WHERE a.id = ?');
    $st->execute([$id]);
    return $st->fetch() ?: null;
}

function is_owner(?array $album, array $user): bool
{
    return $album !== null && (int)$album['user_id'] === (int)$user['id'];
}

function is_admin(array $user): bool { return ($user['role'] ?? 'user') === 'admin'; }

function boleh_hapus(?array $album, array $user): bool { return is_owner($album, $user) || is_admin($user); }

function wajib_pemilik(?array $album, array $user): void
{
    if (!$album) { http_response_code(404); die('Album tidak ditemukan.'); }
    if (!is_owner($album, $user)) { http_response_code(403); die('Akses ditolak: hanya pemilik album yang boleh melakukan ini.'); }
}

function wajib_boleh_hapus(?array $album, array $user): void
{
    if (!$album) { http_response_code(404); die('Album tidak ditemukan.'); }
    if (!boleh_hapus($album, $user)) { http_response_code(403); die('Akses ditolak: hanya pemilik album atau admin yang boleh menghapus.'); }
}

function hapus_file_foto(string $namaFile): void
{
    $nama  = basename($namaFile);                      // cegah path traversal
    $dasar = pathinfo($nama, PATHINFO_FILENAME);
    foreach ([UPLOAD_DIR, THUMB_DIR] as $dir) {
        if (is_file($dir . $nama)) @unlink($dir . $nama);
    }
    foreach (EKSTENSI_MIME as $ext) {
        $p = ORIG_DIR . $dasar . '.' . $ext;
        if (is_file($p)) @unlink($p);
    }
}

/* ---------- Pengolahan citra (PHP GD) ---------- */
function buat_resource(string $path, string $mime)
{
    switch ($mime) {
        case 'image/jpeg': return @imagecreatefromjpeg($path);
        case 'image/png':  return @imagecreatefrompng($path);
        case 'image/webp': return function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($path) : false;
    }
    return false;
}

// $diputar diisi true bila gambar benar-benar diputar
function putar_sesuai_exif($img, string $path, string $mime, bool &$diputar)
{
    $diputar = false;
    if ($mime !== 'image/jpeg' || !function_exists('exif_read_data')) return $img;
    $exif = @exif_read_data($path);
    $o = $exif['Orientation'] ?? 1;
    $sudut = [3 => 180, 6 => -90, 8 => 90][$o] ?? 0;
    if ($sudut) {
        $hasil = imagerotate($img, $sudut, 0);
        if ($hasil) { imagedestroy($img); $diputar = true; return $hasil; }
    }
    return $img;
}

// Perkecil dengan rasio tetap. Gambar kecil tidak diperbesar. Latar putih untuk transparansi.
function skala_gambar($src, int $maks)
{
    $w = imagesx($src); $h = imagesy($src);
    $skala = min(1, $maks / max($w, $h));
    $nw = max(1, (int)round($w * $skala));
    $nh = max(1, (int)round($h * $skala));
    $dst = imagecreatetruecolor($nw, $nh);
    imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
    imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
    return $dst;
}

// Watermark teks di pojok kanan bawah (font bawaan GD, hanya karakter ASCII)
function beri_watermark($img, string $teks): void
{
    $teks = substr(preg_replace('/[^\x20-\x7E]/', '', $teks), 0, 40);
    if ($teks === '') $teks = 'ClassGallery';
    $w = imagesx($img); $h = imagesy($img);
    $tw = strlen($teks) * 9 + 12; $th = 24;
    $label = imagecreatetruecolor($tw, $th);
    imagefill($label, 0, 0, imagecolorallocate($label, 0, 0, 0));
    imagestring($label, 5, 6, 4, $teks, imagecolorallocate($label, 255, 255, 255));
    $skala = max(1, (int)round($w / 900));          // teks ikut membesar pada foto besar
    $nw = $tw * $skala; $nh = $th * $skala;
    $besar = imagecreatetruecolor($nw, $nh);
    imagecopyresized($besar, $label, 0, 0, 0, 0, $nw, $nh, $tw, $th);
    $m = 10 * $skala;
    $cw = min($nw, $w); $ch = min($nh, $h);
    imagecopymerge($img, $besar, max(0, $w - $cw - $m), max(0, $h - $ch - $m), 0, 0, $cw, $ch, 55);
    imagedestroy($label); imagedestroy($besar);
}

/**
 * Memproses SATU file upload. $opsi: ['kualitas' => int, 'watermark' => string ('' = tanpa)].
 * Alur: validasi -> baca dimensi -> putar EXIF -> resize -> (watermark) -> kompresi JPEG -> simpan.
 * Bila JPEG tidak perlu diubah dan hasil kompresi malah lebih besar, file asli dipakai.
 */
function proses_upload_foto(array $f, int $albumId, array $opsi = []): array
{
    $kualitas = (int)($opsi['kualitas'] ?? JPEG_QUALITY);
    if (!in_array($kualitas, KUALITAS_PILIHAN, true)) $kualitas = JPEG_QUALITY;
    $wmTeks = (string)($opsi['watermark'] ?? '');

    $asli  = basename((string)$f['name']);
    $gagal = fn(string $p) => ['ok' => false, 'nama_asli' => $asli, 'pesan' => $p];

    if ($f['error'] === UPLOAD_ERR_INI_SIZE || $f['error'] === UPLOAD_ERR_FORM_SIZE) return $gagal('Ukuran file melebihi batas server.');
    if ($f['error'] !== UPLOAD_ERR_OK) return $gagal('Upload gagal (kode error ' . $f['error'] . ').');
    if ($f['size'] > MAX_UPLOAD_BYTES) return $gagal('Ukuran file melebihi 5 MB.');
    if (!is_uploaded_file($f['tmp_name'])) return $gagal('File tidak valid.');

    // Validasi berdasarkan ISI file, bukan ekstensi
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    if (!isset(EKSTENSI_MIME[$mime])) return $gagal('Format tidak didukung (hanya JPG, PNG, WebP).');
    $info = @getimagesize($f['tmp_name']);
    if (!$info || $info['mime'] !== $mime) return $gagal('File bukan gambar yang valid.');
    if ($info[0] * $info[1] > MAX_PIXEL) return $gagal('Dimensi gambar terlalu besar (maks. 25 megapiksel).');
    $lebarAsli = (int)$info[0]; $tinggiAsli = (int)$info[1];

    foreach ([UPLOAD_DIR, THUMB_DIR, ORIG_DIR] as $d) { if (!is_dir($d)) @mkdir($d, 0755, true); }

    $src = buat_resource($f['tmp_name'], $mime);
    if (!$src) return $gagal('Gambar tidak dapat diproses (rusak atau WebP tidak didukung server).');

    $diputar = false;
    $src     = putar_sesuai_exif($src, $f['tmp_name'], $mime, $diputar);
    $besar   = skala_gambar($src, MAX_SISI);
    $diresize = imagesx($besar) !== imagesx($src) || imagesy($besar) !== imagesy($src);
    imagedestroy($src);
    if ($wmTeks !== '') beri_watermark($besar, $wmTeks);
    $thumb = skala_gambar($besar, THUMB_SISI);

    $dasar = bin2hex(random_bytes(16));            // nama unik
    $nama  = $dasar . '.jpg';
    $ok = imagejpeg($besar, UPLOAD_DIR . $nama, $kualitas) && imagejpeg($thumb, THUMB_DIR . $nama, 75);
    $lebar = imagesx($besar); $tinggi = imagesy($besar);
    imagedestroy($besar); imagedestroy($thumb);
    if (!$ok) { hapus_file_foto($nama); return $gagal('Gagal menyimpan file. Periksa izin folder uploads.'); }

    clearstatcache(true, UPLOAD_DIR . $nama);
    $awal  = (int)$f['size'];
    $akhir = (int)filesize(UPLOAD_DIR . $nama);

    // Fallback: JPEG yang tidak diubah sama sekali tetapi hasilnya lebih besar -> pakai file asli
    $pakaiAsli = 0;
    if ($mime === 'image/jpeg' && !$diresize && !$diputar && $wmTeks === '' && $akhir > $awal) {
        if (copy($f['tmp_name'], UPLOAD_DIR . $nama)) { $akhir = $awal; $pakaiAsli = 1; }
    }

    $mimeAsli = null;
    if (SIMPAN_ASLI && copy($f['tmp_name'], ORIG_DIR . $dasar . '.' . EKSTENSI_MIME[$mime])) $mimeAsli = $mime;

    try {
        $st = db()->prepare('INSERT INTO photos (album_id, nama_file, nama_file_asli, ukuran_awal, ukuran_akhir, lebar, tinggi, lebar_asli, tinggi_asli, kualitas, watermark, pakai_asli, mime_asli)
                             VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)');
        $st->execute([$albumId, $nama, mb_substr($asli, 0, 255), $awal, $akhir, $lebar, $tinggi, $lebarAsli, $tinggiAsli, $kualitas, $wmTeks !== '' ? 1 : 0, $pakaiAsli, $mimeAsli]);
    } catch (PDOException $ex) {
        hapus_file_foto($nama);
        return $gagal('Gagal menyimpan data ke database.');
    }
    return ['ok' => true, 'nama_asli' => $asli, 'pesan' => 'Berhasil', 'awal' => $awal, 'akhir' => $akhir,
            'lebar' => $lebar, 'tinggi' => $tinggi, 'kualitas' => $kualitas, 'pakai_asli' => $pakaiAsli, 'watermark' => $wmTeks !== ''];
}

/* ---------- Validasi form album ---------- */
function validasi_album(array $in): array
{
    $nama = trim((string)($in['nama_album'] ?? ''));
    $desk = trim((string)($in['deskripsi'] ?? ''));
    $tgl  = trim((string)($in['tanggal_kegiatan'] ?? ''));
    $err  = [];
    if (mb_strlen($nama) < 3 || mb_strlen($nama) > 100) $err[] = 'Nama album harus 3-100 karakter.';
    if (mb_strlen($desk) > 500) $err[] = 'Deskripsi maksimal 500 karakter.';
    if (!tanggal_valid($tgl)) $err[] = 'Tanggal kegiatan tidak valid.';
    return [$err, ['nama_album' => $nama, 'deskripsi' => $desk, 'tanggal_kegiatan' => $tgl]];
}
