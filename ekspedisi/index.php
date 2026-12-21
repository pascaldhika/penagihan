<?php
declare(strict_types=1);

require_once '../helper/auth.php';
require_once '../helper/connection.php';
isLogin();
requireRole(['ekspedisi']);

date_default_timezone_set('Asia/Jakarta');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; frame-ancestors 'none'; base-uri 'self'; form-action 'self'");

/* =========================================================================
 * KONFIGURASI — sesuaikan dengan nama tabel/kolom di database Anda
 * ========================================================================= */
const TABEL = 'distribusisurat';
const KOLOM = [
    'id'           => 'id',
    'tanggal'      => 'tanggal',
    'nopol'        => 'nopol',
    'user_id'      => 'user_id',
    'ekspedisi_id' => 'ekspedisi_id',
    'hasil_dl'     => 'hasil_dl',
];

/* Sumber nama & alamat: database lain di server yang sama */
const TABEL_VEHICLES = 'vehicles';
const KOLOM_VEHICLES = [
    'nopol'     => 'plate_number',
    'nama'      => 'owner_name',
    'alamat'    => 'address',
    'rt'        => 'rt',
    'rw'        => 'rw',
    'desa'      => 'district',
    'kecamatan' => 'regency',
];

/* Ditambahkan di akhir alamat untuk link Maps */
const MAPS_KOTA     = 'Ponorogo';
const MAPS_PROVINSI = 'Jawa Timur';

/* Halaman tujuan tombol "Isi Status" (sesuaikan dengan nama file Anda) */
const HALAMAN_STATUS = 'isi_status.php';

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

/* ---------- Data user & parameter ---------- */
$user     = currentUser();
$nama     = (string)($user['nama'] ?? $user['name'] ?? $user['username'] ?? 'Kurir');
$username = trim((string)($_SESSION['username'] ?? $user['username'] ?? ''));
$uid    = userId();

$q      = trim((string)($_GET['q'] ?? ''));
$q      = mb_substr($q, 0, 80);

$rows  = [];
$error = '';

try {
    if ($username === '') {
        throw new RuntimeException('Username tidak ditemukan di sesi login.');
    }
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

    $T  = ident(TABEL);
    $cI = ident(KOLOM['id']);
    $cT = ident(KOLOM['tanggal']);
    $cP = ident(KOLOM['nopol']);
    $cE = ident(KOLOM['ekspedisi_id']);
    $cH = ident(KOLOM['hasil_dl']);

    // 1) Surat dari database utama
    $st = $connection->prepare(
        "SELECT d.$cI AS id, d.$cT AS tanggal, d.$cP AS nopol
         FROM $T d
         WHERE d.$cE = ? AND (d.$cH IS NULL OR TRIM(d.$cH) = '')
         ORDER BY d.$cT DESC"
    );
    $st->bind_param('s', $username);
    $st->execute();
    $rows = $st->get_result()->fetch_all(MYSQLI_ASSOC);
    $st->close();

    // 2) Data kendaraan dari database kedua
    $kunci = static fn($n): string => mb_strtoupper(str_replace(' ', '', (string)$n));
    $plat  = array_values(array_unique(array_filter(
        array_map(static fn($r) => $kunci($r['nopol']), $rows)
    )));
    $kendaraan = [];

    if ($plat) {
        $V  = ident(TABEL_VEHICLES);
        $vP = ident(KOLOM_VEHICLES['nopol']);
        $vN = ident(KOLOM_VEHICLES['nama']);
        $vA = ident(KOLOM_VEHICLES['alamat']);
        $vR = ident(KOLOM_VEHICLES['rt']);
        $vW = ident(KOLOM_VEHICLES['rw']);
        $vD = ident(KOLOM_VEHICLES['desa']);
        $vK = ident(KOLOM_VEHICLES['kecamatan']);

        $alamatExpr = "CONCAT_WS(', ',
            NULLIF(TRIM(v.$vA), ''),
            CASE WHEN NULLIF(TRIM(v.$vR), '') IS NULL THEN NULL ELSE CONCAT('RT ', TRIM(v.$vR)) END,
            CASE WHEN NULLIF(TRIM(v.$vW), '') IS NULL THEN NULL ELSE CONCAT('RW ', TRIM(v.$vW)) END
        )";

        $mapsExpr = "CONCAT_WS(', ',
            NULLIF(TRIM(v.$vA), ''),
            CASE WHEN NULLIF(TRIM(v.$vR), '') IS NULL THEN NULL ELSE CONCAT('RT ', LPAD(TRIM(v.$vR), 2, '0')) END,
            CASE WHEN NULLIF(TRIM(v.$vW), '') IS NULL THEN NULL ELSE CONCAT('RW ', LPAD(TRIM(v.$vW), 2, '0')) END,
            NULLIF(TRIM(v.$vD), ''),
            NULLIF(TRIM(v.$vK), '')
        )";

        $tanda = implode(',', array_fill(0, count($plat), '?'));
        $dbV   = koneksiVehicles();
        $st    = $dbV->prepare(
            "SELECT v.$vP AS nopol, v.$vN AS nama,
                    $alamatExpr AS alamat, $mapsExpr AS alamat_maps
             FROM $V v
             WHERE v.$vP IN ($tanda)"
        );
        $st->bind_param(str_repeat('s', count($plat)), ...$plat);
        $st->execute();
        foreach ($st->get_result() as $v) {
            $kendaraan[$kunci($v['nopol'])] = $v;
        }
        $st->close();
        $dbV->close();
    }

    // 3) Gabungkan
    foreach ($rows as &$r) {
        $v = $kendaraan[$kunci($r['nopol'])] ?? [];
        $r['nama']        = $v['nama'] ?? '';
        $r['alamat']      = $v['alamat'] ?? '';
        $r['alamat_maps'] = $v['alamat_maps'] ?? '';
    }
    unset($r);

    // 4) Pencarian nopol, nama, atau alamat
    if ($q !== '') {
        $rows = array_values(array_filter($rows, static function (array $r) use ($q): bool {
            foreach (['nopol', 'nama', 'alamat'] as $k) {
                if (mb_stripos((string)$r[$k], $q) !== false) {
                    return true;
                }
            }
            return false;
        }));
    }
} catch (Throwable $ex) {
    error_log('[ekspedisi] ' . $ex->getMessage());
    $rows  = [];
    $error = 'Data surat belum bisa dimuat. Coba muat ulang halaman.';
}

$count   = count($rows);
?>
<!DOCTYPE html>
<html lang="id" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#f3f6fb">
    <meta name="robots" content="noindex, nofollow">
    <title>Ekspedisi &mdash; Dashboard Penagihan</title>
    <!-- Dimuat sebelum CSS agar tema tersimpan langsung terpasang (tanpa kedip) -->
    <script src="../assets/js/theme.js"></script>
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
            <div class="top-actions">
                <button type="button" class="icon-btn icon-btn-theme" id="themeToggle" aria-label="Beralih ke tema gelap" aria-pressed="false" title="Ganti tema">
                    <!-- Bulan: tampil saat tema terang (klik untuk gelap) -->
                    <svg class="i-moon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/></svg>
                    <!-- Matahari: tampil saat tema gelap (klik untuk terang) -->
                    <svg class="i-sun" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>
                </button>
                <a href="../logout.php" class="icon-btn icon-btn-logout" aria-label="Keluar" title="Keluar">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                </a>
            </div>
        </div>
    </header>

    <main class="wrap">

        <?php if (isset($_GET['saved'])): ?>
            <div class="notice ok" role="status">Status berhasil disimpan.</div>
        <?php endif; ?>

        <form class="search" method="get" action="" role="search">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M21 21l-4.3-4.3"/></svg>
            <input type="search" name="q" value="<?= h($q) ?>" placeholder="Cari nopol, nama, atau alamat" aria-label="Cari surat" maxlength="80" enterkeyhint="search" autocomplete="off">
        </form>

        <?php if ($error !== ''): ?>
            <div class="notice err" role="alert"><?= h($error) ?></div>
        <?php elseif (!$rows): ?>
            <div class="empty">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/></svg>
                <h2><?= ($q !== '') ? 'Tidak ada surat yang cocok' : 'Semua surat sudah ada hasilnya' ?></h2>
                <p><?= ($q !== '') ? 'Coba ubah kata kunci pencarian.' : 'Surat baru yang ditugaskan kepada Anda akan muncul di sini.' ?></p>
                <?php if ($q !== ''): ?><a class="btn btn-ghost" href="?">Hapus pencarian</a><?php endif; ?>
            </div>
        <?php else: ?>
            <p class="count"><?= $count ?> surat belum ada hasil DL</p>

            <ul class="list">
                <?php foreach ($rows as $i => $r):
                    [$tgl, $badge] = tglIndo($r['tanggal'] ?? null);
                    $alamat     = trim((string)($r['alamat'] ?? ''));
                    $mapsBase   = trim((string)($r['alamat_maps'] ?? ''));
                    $mapsQuery  = $mapsBase !== ''
                        ? $mapsBase . ', ' . MAPS_KOTA . ', ' . MAPS_PROVINSI
                        : '';
                    $maps       = 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($mapsQuery);
                    $statusUrl = HALAMAN_STATUS . '?id=' . rawurlencode((string)($r['id'] ?? ''));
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
                    <div class="actions">
                        <a class="btn btn-primary" href="<?= h($statusUrl) ?>">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><rect x="8" y="2" width="8" height="4" rx="1"/><path d="M9 14l2 2 4-4"/></svg>
                            Isi Status
                        </a>
                        <?php if ($alamat !== ''): ?>
                        <a class="btn btn-ghost btn-nav" href="<?= h($maps) ?>" target="_blank" rel="noopener noreferrer">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polygon points="3 11 22 2 13 21 11 13 3 11"/></svg>
                            Navigasi
                        </a>
                        <?php else: ?>
                        <span class="btn btn-ghost btn-nav is-disabled" aria-disabled="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polygon points="3 11 22 2 13 21 11 13 3 11"/></svg>
                            Navigasi
                        </span>
                        <?php endif; ?>
                    </div>
                </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </main>

    <div class="toast" id="toast" role="status" aria-live="polite"></div>
    <script src="../assets/js/ekspedisi.js"></script>
</body>
</html>