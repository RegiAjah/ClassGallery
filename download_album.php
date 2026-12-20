<?php
// Mengunduh seluruh foto sebuah album sebagai ZIP (boleh untuk semua pengguna login)
require_once __DIR__ . '/includes/auth.php';
require_login();
session_write_close();

$id = (int)($_GET['id'] ?? 0);
$album = get_album($id);
if (!$album) { http_response_code(404); die('Album tidak ditemukan.'); }
if (!class_exists('ZipArchive')) die('Ekstensi zip belum aktif. Aktifkan extension=zip di php.ini lalu restart Apache.');

$st = db()->prepare('SELECT nama_file, nama_file_asli FROM photos WHERE album_id = ? ORDER BY id');
$st->execute([$id]);
$rows = $st->fetchAll();
if (!$rows) die('Album ini belum berisi foto.');

$tmp = tempnam(sys_get_temp_dir(), 'cg');
$zip = new ZipArchive();
if ($zip->open($tmp, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) { @unlink($tmp); die('Gagal membuat file ZIP.'); }

$i = 0;
foreach ($rows as $r) {
    $path = UPLOAD_DIR . basename($r['nama_file']);
    if (!is_file($path)) continue;
    $i++;
    $dasar = preg_replace('/[^A-Za-z0-9_-]+/', '_', pathinfo($r['nama_file_asli'], PATHINFO_FILENAME));
    $dasar = trim((string)$dasar, '_') ?: 'foto';
    $zip->addFile($path, sprintf('%03d_%s.jpg', $i, $dasar));
}
$zip->close();

$slug = trim((string)preg_replace('/[^A-Za-z0-9_-]+/', '_', $album['nama_album']), '_') ?: 'album';
header('Content-Type: application/zip');
header('Content-Disposition: attachment; filename="album_' . $slug . '.zip"');
header('Content-Length: ' . filesize($tmp));
readfile($tmp);
@unlink($tmp);
