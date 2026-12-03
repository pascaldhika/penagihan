<?php
declare(strict_types=1);

require_once '../helper/auth.php';
require_once '../helper/connection.php';
isLogin();
requireRole(['ekspedisi']); // admin/user dialihkan ke dashboard

date_default_timezone_set('Asia/Jakarta');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; frame-ancestors 'none'; base-uri 'self'; form-action 'self'");

/* =========================================================================
 * KONFIGURASI — sesuaikan dengan nama tabel/kolom di database Anda
 * ========================================================================= */
const TABEL = 'distribusisurat';
const KOLOM = [
    'tanggal' => 'tanggal',   // tanggal surat / distribusi
    'nopol'   => 'nopol',     // nomor polisi
    'nama'    => 'nama',      // nama penerima / wajib pajak
    'alamat'  => 'alamat',    // alamat tujuan
    'user_id' => 'user_id',   // pemilik data (user ekspedisi)
];
const PER_HALAMAN = 15;

/* ---------- Helper ---------- */
function h(?string $v): string
{
    return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Nama tabel/kolom hanya boleh huruf, angka, underscore (aman dipakai di SQL). */
function ident(string $v): string
{
    if (!preg_match('/^[A-Za-z0-9_]+$/', $v)) {
        throw new RuntimeException('Konfigurasi tabel/kolom tidak valid.');
    }
    return '`' . $v . '`';
}

function tglIndo(?string $tgl): array
{
    $t = $tgl ? strtotime($tgl) : false;
    if ($t === false) {
        return [(string)$tgl, ''];
    }
    $hari  = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
    $bulan = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $label = $hari[(int)date('w', $t)] . ', ' . date('j', $t) . ' ' . $bulan[(int)date('n', $t)] . ' ' . date('Y', $t);
    $d     = date('Y-m-d', $t);
    $badge = $d === date('Y-m-d') ? 'Hari ini' : ($d === date('Y-m-d', strtotime('-1 day')) ? 'Kemarin' : '');
    return [$label, $badge];
}

function urlHalaman(array $over = []): string
{
    $q = array_merge(['q' => $_GET['q'] ?? '', 'range' => $_GET['range'] ?? 'semua', 'limit' => $_GET['limit'] ?? ''], $over);
    $q = array_filter($q, static fn($v) => $v !== '' && $v !== null);
    return '?' . http_build_query($q);
}

/* ---------- Data user & parameter ---------- */
$user   = currentUser();
$nama   = (string)($user['nama'] ?? $user['name'] ?? $user['username'] ?? 'Kurir');
$uid    = userId();

$q      = trim((string)($_GET['q'] ?? ''));
$q      = mb_substr($q, 0, 80);
$range  = in_array($_GET['range'] ?? '', ['today', 'week', 'semua'], true) ? $_GET['range'] : 'semua';
$limit  = max(PER_HALAMAN, min(300, (int)($_GET['limit'] ?? PER_HALAMAN)));

$rows = [];
$total = $filtered = $hariIni = 0;
$error = '';

try {
    if ($uid === null) {
        throw new RuntimeException('ID user tidak ditemukan di sesi login.');
    }
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

    $T   = ident(TABEL);
    $cT  = ident(KOLOM['tanggal']);
    $cP  = ident(KOLOM['nopol']);
    $cN  = ident(KOLOM['nama']);
    $cA  = ident(KOLOM['alamat']);
    $cU  = ident(KOLOM['user_id']);

    // Ringkasan (tanpa filter pencarian)
    $st = $connection->prepare("SELECT COUNT(*) AS total, COALESCE(SUM(DATE($cT) = CURDATE()), 0) AS hari_ini FROM $T WHERE $cU = ?");
    $st->bind_param('s', $uid);
    $st->execute();
    $sum = $st->get_result()->fetch_assoc() ?: [];
    $st->close();
    $total   = (int)($sum['total'] ?? 0);
    $hariIni = (int)($sum['hari_ini'] ?? 0);

    // Kondisi filter — SELALU dibatasi user_id yang login
    $where  = "$cU = ?";
    $types  = 's';
    $params = [$uid];
    if ($range === 'today') {
        $where .= " AND DATE($cT) = CURDATE()";
    } elseif ($range === 'week') {
        $where .= " AND DATE($cT) >= (CURDATE() - INTERVAL 6 DAY)";
    }
    if ($q !== '') {
        $like   = '%' . addcslashes($q, '\\%_') . '%';
        $where .= " AND ($cP LIKE ? OR $cN LIKE ? OR $cA LIKE ?)";
        $types .= 'sss';
        array_push($params, $like, $like, $like);
    }

    $st = $connection->prepare("SELECT COUNT(*) AS n FROM $T WHERE $where");
    $st->bind_param($types, ...$params);
    $st->execute();
    $filtered = (int)($st->get_result()->fetch_assoc()['n'] ?? 0);
    $st->close();

    $st = $connection->prepare("SELECT $cT AS tanggal, $cP AS nopol, $cN AS nama, $cA AS alamat FROM $T WHERE $where ORDER BY $cT DESC LIMIT ?");
    $paramsList = [...$params, $limit];
    $st->bind_param($types . 'i', ...$paramsList);
    $st->execute();
    $rows = $st->get_result()->fetch_all(MYSQLI_ASSOC);
    $st->close();
} catch (Throwable $ex) {
    error_log('[ekspedisi] ' . $ex->getMessage());
    $error = 'Data surat belum bisa dimuat. Coba muat ulang halaman.';
}

$shown   = count($rows);
$filters = ['semua' => 'Semua', 'today' => 'Hari ini', 'week' => '7 hari'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#0a0e27">
    <meta name="robots" content="noindex, nofollow">
    <title>Ekspedisi &mdash; Dashboard Penagihan</title>
    <link rel="stylesheet" href="../assets/css/ekspedisi.css">
</head>
<body>
    <header class="topbar">
        <div class="topbar-inner">
            <div class="who">
                <span class="avatar" aria-hidden="true"><?= h(mb_strtoupper(mb_substr($nama, 0, 1)) ?: 'K') ?></span>
                <div>
                    <p class="who-label">Ekspedisi</p>
                    <p class="who-name"><?= h($nama) ?></p>
                </div>
            </div>
            <a href="../logout.php" class="icon-btn" aria-label="Keluar" title="Keluar">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
            </a>
        </div>
    </header>

    <main class="wrap">
        <section class="stats" aria-label="Ringkasan">
            <div class="stat"><span class="stat-num"><?= $total ?></span><span class="stat-lbl">Total surat</span></div>
            <div class="stat"><span class="stat-num"><?= $hariIni ?></span><span class="stat-lbl">Hari ini</span></div>
        </section>

        <form class="search" method="get" action="" role="search">
            <input type="hidden" name="range" value="<?= h($range) ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M21 21l-4.3-4.3"/></svg>
            <input type="search" name="q" value="<?= h($q) ?>" placeholder="Cari nopol, nama, atau alamat" aria-label="Cari surat" maxlength="80" enterkeyhint="search" autocomplete="off">
        </form>

        <nav class="chips" aria-label="Filter tanggal">
            <?php foreach ($filters as $key => $label): ?>
                <a class="chip<?= $range === $key ? ' on' : '' ?>" href="<?= h(urlHalaman(['range' => $key, 'limit' => ''])) ?>"<?= $range === $key ? ' aria-current="true"' : '' ?>><?= h($label) ?></a>
            <?php endforeach; ?>
        </nav>

        <?php if ($error !== ''): ?>
            <div class="notice err" role="alert"><?= h($error) ?></div>
        <?php elseif (!$rows): ?>
            <div class="empty">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/></svg>
                <h2><?= ($q !== '' || $range !== 'semua') ? 'Tidak ada surat yang cocok' : 'Belum ada surat' ?></h2>
                <p><?= ($q !== '' || $range !== 'semua') ? 'Coba ubah kata kunci atau pilih filter "Semua".' : 'Surat yang ditugaskan kepada Anda akan muncul di sini.' ?></p>
                <?php if ($q !== '' || $range !== 'semua'): ?><a class="btn btn-ghost" href="?">Hapus filter</a><?php endif; ?>
            </div>
        <?php else: ?>
            <p class="count">Menampilkan <?= $shown ?> dari <?= $filtered ?> surat</p>

            <ul class="list">
                <?php foreach ($rows as $i => $r):
                    [$tgl, $badge] = tglIndo($r['tanggal'] ?? null);
                    $alamat = trim((string)($r['alamat'] ?? ''));
                    $maps   = 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($alamat);
                ?>
                <li class="card" id="c<?= $i ?>">
                    <div class="card-top">
                        <span class="plate"><?= h(mb_strtoupper(trim((string)($r['nopol'] ?? '')))) ?: '&mdash;' ?></span>
                        <span class="date">
                            <?php if ($badge): ?><em class="badge"><?= h($badge) ?></em><?php endif; ?>
                            <?= h($tgl) ?>
                        </span>
                    </div>
                    <h2 class="name"><?= h((string)($r['nama'] ?? '')) ?: '&mdash;' ?></h2>
                    <p class="addr">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 22s7-6.2 7-12a7 7 0 1 0-14 0c0 5.8 7 12 7 12z"/><circle cx="12" cy="10" r="2.5"/></svg>
                        <span><?= h($alamat) ?: 'Alamat belum diisi' ?></span>
                    </p>
                    <?php if ($alamat !== ''): ?>
                    <div class="actions">
                        <a class="btn btn-primary" href="<?= h($maps) ?>" target="_blank" rel="noopener noreferrer">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polygon points="3 11 22 2 13 21 11 13 3 11"/></svg>
                            Navigasi
                        </a>
                        <button type="button" class="btn btn-ghost js-copy" data-text="<?= h($alamat) ?>">Salin alamat</button>
                    </div>
                    <?php endif; ?>
                </li>
                <?php endforeach; ?>
            </ul>

            <?php if ($shown < $filtered): ?>
                <a class="btn btn-ghost more" href="<?= h(urlHalaman(['limit' => (string)($limit + PER_HALAMAN)])) ?>#c<?= $shown ?>">Muat <?= min(PER_HALAMAN, $filtered - $shown) ?> surat lagi</a>
            <?php endif; ?>
        <?php endif; ?>
    </main>

    <div class="toast" id="toast" role="status" aria-live="polite"></div>
    <script src="../assets/js/ekspedisi.js"></script>
</body>
</html>