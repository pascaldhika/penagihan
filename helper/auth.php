<?php
declare(strict_types=1);

/**
 * helper/auth.php — dipakai semua halaman yang butuh login.
 *
 *   require_once '../helper/auth.php';
 *   isLogin();                          // wajib login
 *   requireRole(['admin', 'user']);     // (opsional) batasi per role
 *
 * Jika auth.php lama punya fungsi lain, pindahkan ke file ini.
 */

const SESSION_LIFETIME = 24 * 60 * 60; // sesi bertahan 24 jam
const IDLE_TIMEOUT     = SESSION_LIFETIME; // logout otomatis setelah 24 jam tidak aktif

/** Halaman tujuan tiap role, relatif terhadap root aplikasi. Sesuaikan nama folder bila berbeda. */
const ROLE_HOME = [
    'superadmin' => '/dashboard/index.php',
    'admin'      => '/dashboard/index.php',
    'user'       => '/ntpcetakulang/index.php',
    'ekspedisi'  => '/ekspedisi/index.php',
];

function startSecureSession(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (int)($_SERVER['SERVER_PORT'] ?? 0) === 443;

    // Server jangan menghapus data sesi sebelum 24 jam
    ini_set('session.gc_maxlifetime', (string)SESSION_LIFETIME);

    session_set_cookie_params([
        'lifetime' => SESSION_LIFETIME, // cookie bertahan 24 jam (tetap hidup walau browser ditutup)
        'path'     => '/',
        'secure'   => $https,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

/** Path web root aplikasi (folder induk helper/), mis. "" atau "/penagihan". */
function appBasePath(): string
{
    $root = realpath((string)($_SERVER['DOCUMENT_ROOT'] ?? ''));
    $app  = realpath(dirname(__DIR__));
    if ($root && $app && stripos($app, $root) === 0) {
        return rtrim(str_replace('\\', '/', substr($app, strlen($root))), '/');
    }
    return '';
}

function loginUrl(): string
{
    return appBasePath() . '/login.php';
}

/** Role user (huruf kecil) dari baris tabel user / data sesi. */
function roleOf(array $user): string
{
    return strtolower(trim((string)($user['role'] ?? '')));
}

/** URL halaman utama untuk sebuah role; string kosong jika role tidak dikenal. */
function homeUrl(string $role): string
{
    return isset(ROLE_HOME[$role]) ? appBasePath() . ROLE_HOME[$role] : '';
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

/** ID user yang login (kolom id / user_id / id_user), atau null. */
function userId(): ?string
{
    $u = currentUser();
    foreach (['id', 'user_id', 'id_user'] as $k) {
        if (isset($u[$k]) && $u[$k] !== '') {
            return (string)$u[$k];
        }
    }
    return null;
}

/** Guard: panggil di awal halaman. Belum login / sesi habis → ke halaman login. */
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

    // Perpanjang cookie sesi setiap request
    $p = session_get_cookie_params();
    setcookie(session_name(), session_id(), [
        'expires'  => time() + SESSION_LIFETIME,
        'path'     => $p['path'],
        'domain'   => $p['domain'],
        'secure'   => $p['secure'],
        'httponly' => $p['httponly'],
        'samesite' => $p['samesite'] ?: 'Lax',
    ]);
}

/** Batasi halaman untuk role tertentu; role lain dialihkan ke halaman miliknya. */
function requireRole(array $allowed): void
{
    $role = roleOf(currentUser());
    if ($role === 'superadmin' || in_array($role, $allowed, true)) {
        return;
    }
    if (in_array($role, $allowed, true)) {
        return;
    }
    $home = homeUrl($role);
    if ($home === '') { // role tidak dikenal → keluarkan
        destroySession();
        $home = loginUrl();
    }

    // Cegah redirect berulang: jika halaman tujuan sama dengan halaman ini, tampilkan akses ditolak
    $sekarang = (string)parse_url((string)($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH);
    if ($sekarang === $home) {
        http_response_code(403);
        echo 'Akses ditolak: role Anda tidak diizinkan membuka halaman ini.';
        exit;
    }

    header('Location: ' . $home);
    exit;
}
