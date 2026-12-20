<?php
// Perlindungan CSRF: setiap form POST membawa token acak yang disimpan di session.
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function csrf_verify(): void
{
    $kirim = $_POST['csrf_token'] ?? '';
    if (!is_string($kirim) || !hash_equals($_SESSION['csrf'] ?? '', $kirim)) {
        http_response_code(419);
        die('Token keamanan tidak valid. Kembali ke halaman sebelumnya, muat ulang, lalu coba lagi.');
    }
}

// Semua aksi yang mengubah data wajib POST + token valid
function wajib_post(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        die('Metode tidak diizinkan.');
    }
    csrf_verify();
}
