<?php
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/csrf.php';

function current_user(): ?array
{
    static $user = false;
    if ($user === false) {
        $user = null;
        if (!empty($_SESSION['user_id'])) {
            $st = db()->prepare('SELECT id, nama, email, role, created_at FROM users WHERE id = ?');
            $st->execute([$_SESSION['user_id']]);
            $user = $st->fetch() ?: null;
        }
    }
    return $user;
}

function require_login(): array
{
    $user = current_user();
    if (!$user) {
        flash('error', 'Silakan login terlebih dahulu.');
        redirect('login.php');
    }
    return $user;
}

function login_user(int $id): void
{
    session_regenerate_id(true);   // cegah session fixation
    $_SESSION['user_id'] = $id;
}

function logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

/* ---------- Pembatasan percobaan login: 5x gagal per email+IP atau 20x per IP dalam 15 menit ---------- */
function ip_klien(): string { return substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45); }

function login_diblokir(string $email): bool
{
    db()->exec('DELETE FROM login_attempts WHERE waktu < (NOW() - INTERVAL 1 DAY)');
    $st = db()->prepare('SELECT COALESCE(SUM(email = ?), 0) AS per_email, COUNT(*) AS per_ip
                         FROM login_attempts WHERE ip = ? AND waktu > (NOW() - INTERVAL 15 MINUTE)');
    $st->execute([mb_substr($email, 0, 150), ip_klien()]);
    $r = $st->fetch();
    return (int)$r['per_email'] >= 5 || (int)$r['per_ip'] >= 20;
}

function catat_login_gagal(string $email): void
{
    db()->prepare('INSERT INTO login_attempts (email, ip) VALUES (?, ?)')->execute([mb_substr($email, 0, 150), ip_klien()]);
}

function hapus_login_gagal(string $email): void
{
    db()->prepare('DELETE FROM login_attempts WHERE email = ? AND ip = ?')->execute([mb_substr($email, 0, 150), ip_klien()]);
}

/* ---------- Kode pemulihan (lupa password tanpa email) ----------
   Dibuat saat registrasi / dari Profil, ditampilkan SEKALI, disimpan sebagai hash.
   Bila dipakai untuk reset, kode lama dibuang dan dibuatkan kode baru. */
function normalisasi_kode(string $kode): string
{
    return preg_replace('/[^A-Z0-9]/', '', strtoupper($kode));
}

function simpan_kode_pemulihan(int $userId): string
{
    $abjad = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';     // tanpa huruf/angka yang mirip (I, O, 0, 1)
    $kode = '';
    for ($i = 0; $i < 12; $i++) $kode .= $abjad[random_int(0, strlen($abjad) - 1)];
    db()->prepare('UPDATE users SET kode_pemulihan = ? WHERE id = ?')->execute([password_hash($kode, PASSWORD_DEFAULT), $userId]);
    return implode('-', str_split($kode, 4));
}
