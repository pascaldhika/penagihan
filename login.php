<?php
declare(strict_types=1);

/**
 * Login — Dashboard Penagihan
 * Keamanan: prepared statement, CSRF token, pembatasan percobaan login (per IP & username),
 * session fixation protection, cookie aman, CSP + security headers, pesan error generik.
 */

require_once 'helper/connection.php';
require_once 'helper/auth.php';

// ---------- Konfigurasi ----------
const MAX_ATTEMPTS_IP   = 5;    // gagal per IP dalam jendela waktu
const MAX_ATTEMPTS_USER = 10;   // gagal per username dalam jendela waktu
const LOCK_MINUTES      = 10;   // lama jendela & penguncian
const APP_NAME          = 'Dashboard Penagihan';

// ---------- Session aman ----------
$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (int)($_SERVER['SERVER_PORT'] ?? 0) === 443;
session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/',
    'secure'   => $isHttps,
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();

// ---------- Header keamanan ----------
$nonce = base64_encode(random_bytes(16));
header_remove('X-Powered-By');
header("Content-Security-Policy: default-src 'self'; style-src 'self' 'nonce-$nonce'; script-src 'self' 'nonce-$nonce'; img-src 'self' data:; form-action 'self'; frame-ancestors 'none'; base-uri 'self'");
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');
header('Cache-Control: no-store');

// Sudah login → langsung ke halaman sesuai role
if (!empty($_SESSION['login'])) {
    $home = homeUrl(roleOf((array)$_SESSION['login']));
    if ($home !== '') {
        header('Location: ' . $home);
        exit;
    }
    $_SESSION = []; // role tidak dikenal → paksa login ulang
}

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// ---------- Helper ----------
function e(string $v): string
{
    return htmlspecialchars($v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Jumlah gagal & detik sejak gagal terakhir untuk kolom (ip/username) tertentu. */
function failedStats(mysqli $db, string $column, string $value): array
{
    $col = $column === 'ip' ? 'ip' : 'username'; // whitelist kolom
    $sql = "SELECT COUNT(*) AS c, TIMESTAMPDIFF(SECOND, MAX(attempted_at), NOW()) AS since
            FROM login_attempts
            WHERE $col = ? AND attempted_at > (NOW() - INTERVAL " . LOCK_MINUTES . " MINUTE)";
    $st = $db->prepare($sql);
    $st->bind_param('s', $value);
    $st->execute();
    $r = $st->get_result()->fetch_assoc();
    $st->close();
    return [(int)($r['c'] ?? 0), (int)($r['since'] ?? 0)];
}

/** Sisa detik penguncian (0 = tidak terkunci). */
function lockRemaining(mysqli $db, string $ip, string $username): int
{
    $remain = 0;
    foreach ([['ip', $ip, MAX_ATTEMPTS_IP], ['username', $username, MAX_ATTEMPTS_USER]] as [$col, $val, $max]) {
        if ($val === '') {
            continue;
        }
        [$count, $since] = failedStats($db, $col, $val);
        if ($count >= $max) {
            $remain = max($remain, LOCK_MINUTES * 60 - $since);
        }
    }
    return max(0, $remain);
}

// ---------- Proses login ----------
$error  = '';
$locked = 0;
$old    = '';
$ip     = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';

try {
    // Tabel pencatat percobaan login (dibuat otomatis sekali)
    $connection->query("CREATE TABLE IF NOT EXISTS login_attempts (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        ip VARCHAR(45) NOT NULL,
        username VARCHAR(100) NOT NULL,
        attempted_at DATETIME NOT NULL,
        INDEX idx_ip (ip, attempted_at),
        INDEX idx_user (username, attempted_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $username = trim((string)($_POST['username'] ?? ''));
        $password = (string)($_POST['password'] ?? '');
        $old      = mb_substr($username, 0, 100);

        if (!hash_equals($_SESSION['csrf'], (string)($_POST['csrf'] ?? ''))) {
            $error = 'Sesi formulir sudah berakhir. Muat ulang halaman lalu coba lagi.';
        } elseif ($username === '' || $password === '' || mb_strlen($username) > 100 || strlen($password) > 1000) {
            $error = 'Isi username dan password.';
        } elseif (($locked = lockRemaining($connection, $ip, $username)) > 0) {
            $error = 'Terlalu banyak percobaan login.';
        } else {
            $st = $connection->prepare('SELECT * FROM user WHERE username = ? LIMIT 1');
            $st->bind_param('s', $username);
            $st->execute();
            $row = $st->get_result()->fetch_assoc();
            $st->close();

            // Tetap jalankan verifikasi walau user tidak ada (mencegah timing attack / user enumeration)
            $hash = $row['password'] ?? password_hash('dummy-password', PASSWORD_DEFAULT);
            $ok   = password_verify($password, $hash) && $row !== null;
            $home = $ok ? homeUrl(roleOf($row)) : '';
            $noAccess = $ok && $home === ''; // password benar tapi role tidak dikenal

            if ($ok && !$noAccess) {
                // Upgrade hash otomatis jika algoritma/cost sudah usang
                if (password_needs_rehash($hash, PASSWORD_DEFAULT)) {
                    $new = password_hash($password, PASSWORD_DEFAULT);
                    $up  = $connection->prepare('UPDATE user SET password = ? WHERE username = ?');
                    $up->bind_param('ss', $new, $username);
                    $up->execute();
                    $up->close();
                }

                // Bersihkan catatan gagal
                $del = $connection->prepare('DELETE FROM login_attempts WHERE ip = ? OR username = ?');
                $del->bind_param('ss', $ip, $username);
                $del->execute();
                $del->close();

                session_regenerate_id(true);          // cegah session fixation
                unset($row['password']);              // jangan simpan hash di session
                $_SESSION['login']         = $row;
                $_SESSION['last_activity'] = time();
                $_SESSION['csrf']          = bin2hex(random_bytes(32));
                header('Location: ' . $home);
                exit;
            }

            if ($noAccess) {
                $error = 'Akun Anda belum memiliki hak akses. Hubungi administrator.';
            } else {

            // Gagal: catat percobaan
            $ins = $connection->prepare('INSERT INTO login_attempts (ip, username, attempted_at) VALUES (?, ?, NOW())');
            $ins->bind_param('ss', $ip, $username);
            $ins->execute();
            $ins->close();

            // Bersihkan data lama sesekali
            if (random_int(1, 20) === 1) {
                $connection->query('DELETE FROM login_attempts WHERE attempted_at < (NOW() - INTERVAL 1 DAY)');
            }

            $locked = lockRemaining($connection, $ip, $username);
            $error  = $locked > 0
                ? 'Terlalu banyak percobaan login.'
                : 'Username atau password salah.';
            }
        }
    }
} catch (Throwable $ex) {
    error_log('[login] ' . $ex->getMessage());
    $error = 'Terjadi gangguan pada sistem. Coba lagi sebentar.';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <meta name="color-scheme" content="dark">
  <meta name="theme-color" content="#0a0e27">
  <meta name="robots" content="noindex, nofollow">
  <title>Masuk &mdash; <?= e(APP_NAME) ?></title>


  <style nonce="<?= $nonce ?>">
    /* Tema mengikuti templatemo-graph-page.css: latar #0a0e27, aksen #00ffcc/#00ccff, CTA #ff6b6b→#ff8e53 */
    :root {
      --bg: #0a0e27; --bg-2: #1a1f3a; --ink: #ffffff; --muted: #a0a0a0; --dim: #707070;
      --line: rgba(255, 255, 255, .1); --card: rgba(255, 255, 255, .03); --field: rgba(255, 255, 255, .05);
      --accent: #00ffcc; --accent-2: #00ccff; --cta-1: #ff6b6b; --cta-2: #ff8e53;
      --danger: #ff8e82; --danger-bg: rgba(255, 107, 107, .12); --warn: #f0c36a;
      --sans: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
    }
    *, *::before, *::after { box-sizing: border-box; }
    html, body { min-height: 100%; }
    body {
      margin: 0; font-family: var(--sans); color: var(--ink); line-height: 1.5; overflow-x: hidden;
      -webkit-font-smoothing: antialiased; background: linear-gradient(135deg, var(--bg) 0%, var(--bg-2) 100%) fixed;
    }

    /* Bentuk geometris latar */
    .shapes { position: fixed; inset: 0; overflow: hidden; pointer-events: none; z-index: 0; }
    .shape { position: absolute; border: 2px solid rgba(0, 255, 204, .3); animation: float 16s ease-in-out infinite; }
    .shape1 { width: 300px; height: 300px; top: 10%; left: -150px; transform: rotate(45deg); }
    .shape2 { width: 200px; height: 200px; top: 60%; right: -100px; border-color: rgba(255, 0, 128, .3); animation-direction: reverse; animation-duration: 20s; }
    .shape3 { width: 150px; height: 150px; bottom: 12%; left: 8%; border-color: rgba(0, 204, 255, .3); transform: rotate(30deg); animation-duration: 18s; }
    .shape4 { width: 220px; height: 220px; top: 8%; right: 6%; border-color: rgba(255, 0, 128, .25); transform: rotate(45deg); animation-duration: 22s; }
    @keyframes float { 0%, 100% { translate: 0 0; } 50% { translate: 0 -24px; } }

    .page {
      position: relative; z-index: 1; min-height: 100vh; min-height: 100dvh; display: grid; place-items: center;
      padding: max(24px, env(safe-area-inset-top)) 16px max(24px, env(safe-area-inset-bottom));
    }

    .card {
      position: relative; overflow: hidden; width: 100%; max-width: 440px; padding: clamp(24px, 6vw, 40px);
      background: var(--card); border: 1px solid var(--line); border-radius: 20px;
      backdrop-filter: blur(12px); -webkit-backdrop-filter: blur(12px); box-shadow: 0 20px 60px rgba(0, 0, 0, .35);
    }
    .card::before { /* garis neon bergerak seperti .stat-card */
      content: ""; position: absolute; top: 0; left: 0; width: 100%; height: 2px;
      background: linear-gradient(90deg, transparent, var(--accent), transparent); animation: scan 3s linear infinite;
    }
    @keyframes scan { 0% { transform: translateX(-100%); opacity: 0; } 50% { opacity: 1; } 100% { transform: translateX(100%); opacity: 0; } }

    .brand { display: flex; flex-direction: column; align-items: center; text-align: center; margin-bottom: 28px; }
    .logo-icon {
      width: 52px; height: 52px; display: grid; place-items: center; margin-bottom: 16px; border-radius: 14px;
      background: linear-gradient(135deg, var(--accent) 0%, var(--accent-2) 100%); box-shadow: 0 0 20px rgba(0, 255, 204, .3);
    }
    .logo-icon svg { width: 28px; height: 28px; }
    .brand h1 {
      margin: 0; font-size: clamp(1.9rem, 7vw, 2.25rem); font-weight: 700; letter-spacing: .04em;
      background: linear-gradient(135deg, #fff 0%, var(--accent) 100%); -webkit-background-clip: text; background-clip: text; -webkit-text-fill-color: transparent;
    }
    .brand p { margin: 6px 0 0; color: var(--muted); font-size: .95rem; }

    .alert {
      display: flex; gap: 10px; align-items: flex-start; margin-bottom: 20px; padding: 12px 14px;
      border: 1px solid rgba(255, 107, 107, .3); border-radius: 10px; background: var(--danger-bg); color: var(--danger); font-size: .93rem;
    }
    .alert svg { width: 18px; height: 18px; flex: none; margin-top: 2px; }

    .field { margin-bottom: 22px; }
    label.lbl { display: block; margin-bottom: 8px; font-size: .9rem; font-weight: 500; color: var(--muted); }
    .control { position: relative; }
    .control > svg.lead { position: absolute; left: 16px; top: 50%; width: 18px; height: 18px; transform: translateY(-50%); color: var(--dim); pointer-events: none; }
    .control input[type="text"], .control input[type="password"] {
      width: 100%; height: 52px; padding: 0 50px 0 46px; font: inherit; font-size: 16px; /* 16px: cegah zoom otomatis iOS */
      color: var(--ink); background: var(--field); border: 1px solid var(--line); border-radius: 10px; transition: all .3s ease;
    }
    .control input:focus { outline: none; border-color: rgba(0, 255, 204, .5); background: rgba(255, 255, 255, .08); box-shadow: 0 0 20px rgba(0, 255, 204, .1); }
    .control input:user-invalid { border-color: rgba(255, 107, 107, .6); }
    .toggle-pw {
      position: absolute; right: 4px; top: 50%; transform: translateY(-50%); width: 44px; height: 44px;
      display: grid; place-items: center; border: 0; border-radius: 10px; background: transparent; color: var(--dim); cursor: pointer; transition: color .3s ease;
    }
    .toggle-pw:hover { color: var(--accent); }
    .toggle-pw:focus-visible, .btn:focus-visible { outline: 3px solid rgba(0, 255, 204, .45); outline-offset: 2px; }
    .toggle-pw svg { width: 20px; height: 20px; }
    .toggle-pw .i-off { display: none; }
    .toggle-pw[aria-pressed="true"] .i-on { display: none; }
    .toggle-pw[aria-pressed="true"] .i-off { display: block; }
    .hint { display: none; margin-top: 6px; font-size: .85rem; color: var(--warn); }
    .hint.show { display: block; }

    .row { margin-bottom: 24px; font-size: .92rem; color: var(--muted); }
    .check { display: inline-flex; align-items: center; gap: 10px; min-height: 44px; cursor: pointer; }
    .check input { width: 20px; height: 20px; accent-color: var(--accent); }

    .btn {
      width: 100%; height: 52px; display: inline-flex; align-items: center; justify-content: center; gap: 10px;
      font: inherit; font-size: 1rem; font-weight: 600; color: #fff; border: 0; border-radius: 30px; cursor: pointer;
      background: linear-gradient(135deg, var(--cta-1), var(--cta-2)); box-shadow: 0 4px 15px rgba(255, 107, 107, .3);
      transition: all .3s ease;
    }
    .btn:hover:not(:disabled) { transform: translateY(-2px); box-shadow: 0 6px 20px rgba(255, 107, 107, .4); }
    .btn:active:not(:disabled) { transform: translateY(0); }
    .btn:disabled { opacity: .6; cursor: not-allowed; box-shadow: none; }
    .spinner { display: none; width: 18px; height: 18px; border: 2.5px solid currentColor; border-right-color: transparent; border-radius: 50%; animation: spin .7s linear infinite; }
    .btn.loading .spinner { display: inline-block; }
    @keyframes spin { to { transform: rotate(360deg); } }

    .foot { margin: 26px 0 0; text-align: center; font-size: .82rem; color: var(--dim); }

    @media (max-width: 420px) { .card { border-radius: 16px; } }
    @media (prefers-reduced-motion: reduce) { *, *::before, *::after { animation: none !important; transition: none !important; } }
  </style>
</head>
<body>
  <div class="shapes" aria-hidden="true"><div class="shape shape1"></div><div class="shape shape2"></div><div class="shape shape3"></div><div class="shape shape4"></div></div>
  <div class="page">
    <section class="card">
        <div class="brand">
          <div class="logo-icon">
            <svg viewBox="0 0 24 24" fill="none" stroke="#0a0e27" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 17l6-6 4 3 8-9"/><path d="M3 21h18"/></svg>
          </div>
          <h1>LOGIN</h1>
          <p><?= e(APP_NAME) ?></p>
        </div>

        <?php if ($error !== ''): ?>
          <div class="alert" role="alert" id="alertBox">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 8v4M12 16h.01"/></svg>
            <div>
              <?= e($error) ?>
              <?php if ($locked > 0): ?>
                Coba lagi dalam <strong id="countdown" data-seconds="<?= (int)$locked ?>"><?= (int)ceil($locked / 60) ?> menit</strong>.
              <?php endif; ?>
            </div>
          </div>
        <?php endif; ?>

        <form id="loginForm" method="post" action="" autocomplete="on">
          <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">

          <div class="field">
            <label class="lbl" for="username">Username</label>
            <div class="control">
              <svg class="lead" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg>
              <input type="text" id="username" name="username" value="<?= e($old) ?>" maxlength="100"
                     autocomplete="username" autocapitalize="none" autocorrect="off" spellcheck="false" required autofocus>
            </div>
          </div>

          <div class="field">
            <label class="lbl" for="password">Password</label>
            <div class="control">
              <svg class="lead" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>
              <input type="password" id="password" name="password" maxlength="1000" autocomplete="current-password" required>
              <button type="button" class="toggle-pw" id="togglePw" aria-label="Tampilkan password" aria-pressed="false">
                <svg class="i-on" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>
                <svg class="i-off" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3l18 18M10.6 5.1A10 10 0 0 1 12 5c6.5 0 10 7 10 7a17 17 0 0 1-3.2 4.1M6.6 6.6A17 17 0 0 0 2 12s3.5 7 10 7a9.7 9.7 0 0 0 4.4-1M9.9 9.9a3 3 0 0 0 4.2 4.2"/></svg>
              </button>
            </div>
            <div class="hint" id="capsHint" role="status">Caps Lock sedang aktif.</div>
          </div>

          <div class="row">
            <label class="check"><input type="checkbox" id="remember"> Ingat username saya</label>
          </div>

          <button type="submit" class="btn" id="submitBtn" <?= $locked > 0 ? 'disabled' : '' ?>>
            <span class="spinner" aria-hidden="true"></span>
            <span id="btnText">Masuk</span>
          </button>
        </form>

        <p class="foot">Lupa password? Hubungi administrator.</p>
      </section>
  </div>

  <script nonce="<?= $nonce ?>">
    (function () {
      var $ = function (id) { return document.getElementById(id); };
      var store = {
        get: function (k) { try { return localStorage.getItem(k); } catch (e) { return null; } },
        set: function (k, v) { try { localStorage.setItem(k, v); } catch (e) {} },
        del: function (k) { try { localStorage.removeItem(k); } catch (e) {} }
      };


      // Tampilkan / sembunyikan password
      var pw = $('password'), tg = $('togglePw');
      tg.addEventListener('click', function () {
        var show = pw.type === 'password';
        pw.type = show ? 'text' : 'password';
        tg.setAttribute('aria-pressed', String(show));
        tg.setAttribute('aria-label', show ? 'Sembunyikan password' : 'Tampilkan password');
        pw.focus();
      });

      // Peringatan Caps Lock
      var caps = $('capsHint');
      function checkCaps(e) {
        if (e.getModifierState) caps.classList.toggle('show', e.getModifierState('CapsLock'));
      }
      pw.addEventListener('keydown', checkCaps);
      pw.addEventListener('keyup', checkCaps);
      pw.addEventListener('blur', function () { caps.classList.remove('show'); });

      // Ingat username (hanya username, bukan password)
      var user = $('username'), rem = $('remember');
      var saved = store.get('rememberedUser');
      if (saved) {
        rem.checked = true;
        if (!user.value) { user.value = saved; pw.focus(); }
      }

      // Kirim: cegah klik ganda + indikator loading
      var form = $('loginForm'), btn = $('submitBtn');
      form.addEventListener('submit', function () {
        if (!form.checkValidity()) return;
        if (rem.checked) store.set('rememberedUser', user.value.trim()); else store.del('rememberedUser');
        btn.classList.add('loading');
        btn.disabled = true;
        $('btnText').textContent = 'Memproses…';
      });
      // Pulihkan tombol saat kembali via tombol Back (bfcache)
      window.addEventListener('pageshow', function (e) {
        if (e.persisted && !$('countdown')) {
          btn.classList.remove('loading'); btn.disabled = false; $('btnText').textContent = 'Masuk';
        }
      });

      // Hitung mundur saat akun terkunci
      var cd = $('countdown');
      if (cd) {
        var left = parseInt(cd.getAttribute('data-seconds'), 10) || 0;
        var tick = function () {
          if (left <= 0) {
            btn.disabled = false;
            var box = $('alertBox'); if (box) box.style.display = 'none';
            return;
          }
          var m = Math.floor(left / 60), s = left % 60;
          cd.textContent = m + ':' + String(s).padStart(2, '0');
          left--; setTimeout(tick, 1000);
        };
        tick();
      }
    })();
  </script>
</body>
</html>