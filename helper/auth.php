<?php
declare(strict_types=1);

/**
 * helper/auth.php — dipakai semua halaman yang butuh login.
 *
 * Cara pakai (tidak berubah dari sebelumnya):
 *   require_once '../helper/auth.php';
 *   isLogin();
 *
 * Catatan: jika auth.php lama Anda punya fungsi lain (mis. isAdmin()), pindahkan ke file ini.
 */

const IDLE_TIMEOUT = 30 * 60; // logout otomatis setelah 30 menit tidak aktif

function startSecureSession(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (int)($_SERVER['SERVER_PORT'] ?? 0) === 443;
    session_set_cookie_params([
        'lifetime' => 0, 'path' => '/', 'secure' => $https, 'httponly' => true, 'samesite' => 'Lax',
    ]);
    session_start();
}

/** URL login.php yang benar dari folder mana pun (root aplikasi = folder induk helper/). */
function loginUrl(): string
{
    $root = realpath((string)($_SERVER['DOCUMENT_ROOT'] ?? ''));
    $app  = realpath(dirname(__DIR__));
    if ($root && $app && strpos($app, $root) === 0) {
        return str_replace('\\', '/', substr($app, strlen($root))) . '/login.php';
    }
    return '../login.php';
}

function destroySession(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

/** Data user yang sedang login (tanpa password), atau array kosong. */
function currentUser(): array
{
    startSecureSession();
    $u = $_SESSION['login'] ?? [];
    unset($u['password']);
    return is_array($u) ? $u : [];
}

/** Guard: panggil di awal halaman. Jika belum login / sesi habis → ke halaman login. */
function isLogin(): void
{
    startSecureSession();

    header('X-Frame-Options: SAMEORIGIN');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: same-origin');
    header('Cache-Control: no-store'); // halaman privat tidak muncul lagi lewat tombol Back setelah logout

    $loggedIn = !empty($_SESSION['login']);
    $expired  = $loggedIn && (time() - (int)($_SESSION['last_activity'] ?? 0)) > IDLE_TIMEOUT;

    if (!$loggedIn || $expired) {
        destroySession();
        header('Location: ' . loginUrl());
        exit;
    }

    $_SESSION['last_activity'] = time();
}