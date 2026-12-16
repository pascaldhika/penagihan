<?php
declare(strict_types=1);

/** Rekap Laporan Penstatusan Surat — khusus superadmin */
require_once '../helper/connection.php';
require_once '../helper/auth.php';

// ================= SESUAIKAN DENGAN DATABASE ANDA =================
// Cukup ubah nama tabel/kolom di sebelah KIRI "AS". Alias di kanan jangan diubah.
const SOURCE = "
    SELECT s.nopol, s.alamat, s.desa, s.kecamatan, s.pkb, s.latitude, s.longitude,
           s.tanggal   AS tgl_surat,
           u.nama      AS ekspedisi,
           s.ekspedisi_id AS eks_id,
           s.tgl_dl    AS tgl_status,
           s.hasil_dl  AS status
    FROM distribusisurat s
    LEFT JOIN user u ON u.username = s.ekspedisi_id
";
const SLA_HARI  = 7;              // batas wajar penstatusan (hari)
const PER_PAGE  = 25;
const PER_PAGE_KINERJA = 5;       // user per halaman di tabel kinerja
const ALAMAT_MAKS = 30;           // jumlah karakter alamat di tabel
const LOGIN_URL = 'login.php';
const LOGOUT_URL = 'logout.php';
// ==================================================================

session_set_cookie_params([
    'lifetime' => 0, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax',
    'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (int)($_SERVER['SERVER_PORT'] ?? 0) === 443,
]);
session_start();

$nonce = base64_encode(random_bytes(16));
header_remove('X-Powered-By');
header("Content-Security-Policy: default-src 'self'; style-src 'self' 'nonce-$nonce'; script-src 'self' 'nonce-$nonce'; img-src 'self' data:; form-action 'self'; frame-ancestors 'none'; base-uri 'self'");
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');
header('Cache-Control: no-store');

// ---------- Hak akses ----------
if (empty($_SESSION['login'])) {
    header('Location: ' . LOGIN_URL);
    exit;
}
if (strtolower((string)roleOf((array)$_SESSION['login'])) !== 'superadmin') {
    http_response_code(403);
    exit('Akses ditolak. Halaman ini hanya untuk superadmin.');
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function g(string $k): string { return is_string($_GET[$k] ?? null) ? trim($_GET[$k]) : ''; }
function isDate(string $d): bool { $x = DateTime::createFromFormat('!Y-m-d', $d); return $x && $x->format('Y-m-d') === $d; }
function angka($v, int $desimal = 0): string { return number_format((float)$v, $desimal, ',', '.'); }
function tgl($d): string { return $d ? date('d/m/Y', strtotime((string)$d)) : '-'; }
function run(mysqli $db, string $sql, array $p = []): array
{
    $st = $db->prepare($sql);
    if ($p) { $st->bind_param(str_repeat('s', count($p)), ...$p); }
    $st->execute();
    return $st->get_result()->fetch_all(MYSQLI_ASSOC);
}

// ---------- Filter ----------
$dari   = isDate(g('dari')) ? g('dari') : date('Y-m-d', strtotime('-30 days'));
$sampai = isDate(g('sampai')) ? g('sampai') : date('Y-m-d');
$status = g('status');
$eks    = g('eks');

$belum = "(r.status IS NULL OR r.status = '')";
$lama  = "DATEDIFF(COALESCE(r.tgl_status, CURDATE()), r.tgl_surat)";
$late  = "($belum AND DATEDIFF(CURDATE(), r.tgl_surat) > " . SLA_HARI . ")";

$where = ["DATE(r.tgl_surat) BETWEEN ? AND ?"];
$par   = [$dari, $sampai];
if ($eks !== '') { $where[] = 'r.eks_id = ?'; $par[] = $eks; }
if ($status === '__belum') { $where[] = $belum; }
elseif ($status !== '')    { $where[] = 'r.status = ?'; $par[] = $status; }

$from   = 'FROM (' . SOURCE . ') AS r';
$filter = "$from WHERE " . implode(' AND ', $where);
$select = "SELECT r.*, $lama AS lama, $late AS telat $filter ORDER BY r.tgl_surat DESC, r.nopol";

$error = '';
$rows = $rekap = $listStatus = $listEks = [];
$sum  = ['total' => 0, 'selesai' => 0, 'belum' => 0, 'telat' => 0, 'rata' => null];
$page = max(1, (int)g('page'));
$pages = 1;
$kpage = max(1, (int)g('kpage'));
$kpages = 1;
$agg = "COUNT(*) AS total, SUM(NOT $belum) AS selesai, SUM($belum) AS belum, SUM($late) AS telat,
        AVG(CASE WHEN NOT $belum THEN $lama END) AS rata";

try {
    // ---------- Export CSV (mengikuti filter aktif) ----------
    if (g('export') === 'csv') {
        $data = run($connection, $select, $par);
        header('Content-Type: text/csv; charset=UTF-8');
        header("Content-Disposition: attachment; filename=\"rekap_status_{$dari}_{$sampai}.csv\"");
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        $put = function (array $r) use ($out) {
            // cegah formula injection di Excel
            $r = array_map(fn($v) => !is_numeric($v) && preg_match('/^[=+\-@\t\r]/', (string)$v) ? "'" . $v : (string)$v, $r);
            fputcsv($out, $r, ';', '"', '');
        };
        $put(['Nopol', 'Alamat', 'Desa', 'Kecamatan', 'PKB', 'Tanggal Surat', 'User Ekspedisi', 'Tanggal Penstatusan', 'Hasil Status', 'Lama (hari)', 'Latitude', 'Longitude']);
        foreach ($data as $d) {
            $put([$d['nopol'], $d['alamat'], $d['desa'], $d['kecamatan'], $d['pkb'], tgl($d['tgl_surat']), $d['ekspedisi'], tgl($d['tgl_status']), $d['status'] ?: 'Belum distatuskan', $d['lama'], $d['latitude'], $d['longitude']]);
        }
        exit;
    }

    $listEks    = run($connection, "SELECT DISTINCT r.eks_id AS v, COALESCE(r.ekspedisi, r.eks_id) AS n $from WHERE r.eks_id IS NOT NULL ORDER BY n");
    $listStatus = run($connection, "SELECT DISTINCT r.status AS v $from WHERE NOT $belum ORDER BY v");
    $sum   = run($connection, "SELECT $agg $filter", $par)[0];
    $rekap = run($connection, "SELECT r.ekspedisi, $agg $filter GROUP BY r.eks_id, r.ekspedisi ", $par);
    // persentase selesai terbesar dulu; jika sama, total terbanyak dulu
    usort($rekap, fn($a, $b) => [$b['selesai'] / max(1, $b['total']), $b['total']] <=> [$a['selesai'] / max(1, $a['total']), $a['total']]);
    $kpages = max(1, (int)ceil(count($rekap) / PER_PAGE_KINERJA));
    $kpage  = min($kpage, $kpages);
    $rekap  = array_slice($rekap, ($kpage - 1) * PER_PAGE_KINERJA, PER_PAGE_KINERJA);
    $pages = max(1, (int)ceil($sum['total'] / PER_PAGE));
    $page  = min($page, $pages);
    $rows  = run($connection, $select . ' LIMIT ' . PER_PAGE . ' OFFSET ' . (($page - 1) * PER_PAGE), $par);
} catch (Throwable $ex) {
    error_log('[rekap] ' . $ex->getMessage());
    if (g('export') === 'csv') { http_response_code(500); exit('Export gagal.'); }
    $error = 'Data gagal dimuat. Periksa nama tabel/kolom pada konstanta SOURCE dan log error server.';
}

$qs = ['dari' => $dari, 'sampai' => $sampai, 'status' => $status, 'eks' => $eks];
$qs += ['page' => $page, 'kpage' => $kpage];
$link = fn(array $x) => '?' . e(http_build_query($x + $qs));
$opt = function (string $val, string $label, string $cur) {
    return '<option value="' . e($val) . '"' . ($val === $cur ? ' selected' : '') . '>' . e($label) . '</option>';
};

function pager(string $param, int $page, int $pages, array $qs, string $anchor): void
{
    if ($pages < 2) { return; }
    $url = fn(int $n) => '?' . e(http_build_query([$param => $n] + $qs)) . '#' . $anchor;
    echo '<nav class="pager" aria-label="Halaman">';
    if ($page > 1) { echo '<a href="' . $url($page - 1) . '">Sebelumnya</a>'; }
    $prev = 0;
    foreach (array_unique(array_merge([1], range(max(1, $page - 2), min($pages, $page + 2)), [$pages])) as $n) {
        if ($n - $prev > 1) { echo '<span>&hellip;</span>'; }
        $prev = $n;
        echo $n === $page ? '<b aria-current="page">' . angka($n) . '</b>' : '<a href="' . $url($n) . '">' . angka($n) . '</a>';
    }
    if ($page < $pages) { echo '<a href="' . $url($page + 1) . '">Berikutnya</a>'; }
    echo '<form method="get" action="#' . $anchor . '">';
    foreach ($qs as $k => $v) {
        if ($k !== $param) { echo '<input type="hidden" name="' . e($k) . '" value="' . e($v) . '">'; }
    }
    echo '<span>Ke halaman</span><input type="number" name="' . $param . '" min="1" max="' . $pages . '" value="' . $page . '" aria-label="Nomor halaman" required>'
       . '<span>dari ' . angka($pages) . '</span><button class="btn">Buka</button></form></nav>';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="color-scheme" content="dark">
<meta name="robots" content="noindex, nofollow">
<title>Rekap Penstatusan Surat &mdash; Dashboard Penagihan</title>
<style nonce="<?= $nonce ?>">
:root{--ink:#fff;--muted:#a0a0a0;--line:rgba(255,255,255,.1);--card:rgba(255,255,255,.03);--field:#1a1f3a;--accent:#00ffcc;--danger:#ff8e82;--warn:#f0c36a}
*{box-sizing:border-box}
body{margin:0;min-height:100vh;font:15px/1.5 -apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif;color:var(--ink);background:linear-gradient(135deg,#0a0e27,#1a1f3a) fixed}
main{max-width:1180px;margin:auto;padding:24px 16px}
header{display:flex;flex-wrap:wrap;justify-content:space-between;gap:12px;align-items:center}
h1{margin:0;font-size:clamp(1.5rem,4vw,2.1rem);background:linear-gradient(135deg,#fff,var(--accent));-webkit-background-clip:text;background-clip:text;-webkit-text-fill-color:transparent}
h2{font-size:1.1rem;margin:0 0 12px}
.card{background:var(--card);border:1px solid var(--line);border-radius:16px;padding:20px;margin-top:18px}
form{display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:12px;align-items:end}
label{display:grid;gap:4px;color:var(--muted);font-size:.85rem}
input,select{width:100%;height:42px;padding:0 10px;font:inherit;color:var(--ink);background:var(--field);border:1px solid var(--line);border-radius:10px}
.btn{display:inline-flex;align-items:center;justify-content:center;height:42px;padding:0 20px;border:0;border-radius:30px;font:inherit;font-weight:600;color:#fff;text-decoration:none;cursor:pointer;background:linear-gradient(135deg,#ff6b6b,#ff8e53)}
.ghost{background:none;border:1px solid var(--line)}
:focus-visible{outline:3px solid rgba(0,255,204,.45);outline-offset:2px}
.actions{display:flex;flex-wrap:wrap;gap:8px}
.stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:12px}
.stats div{color:var(--muted)}
.stats b{display:block;font-size:1.8rem;color:var(--ink)}
.stats .bad b,.bad{color:var(--danger)}
.wrap{overflow-x:auto}
table{width:100%;border-collapse:collapse;white-space:nowrap}
th,td{text-align:left;padding:10px;border-bottom:1px solid var(--line)}
th{color:var(--muted);font-weight:500}
progress{width:110px;height:8px;accent-color:var(--accent)}
.peta{display:inline-grid;place-items:center;width:36px;height:36px;border:1px solid var(--line);border-radius:10px}.peta:hover{background:rgba(0,255,204,.12)}
.ok{color:var(--accent)}.wait{color:var(--warn)}
a{color:var(--accent)}a.btn{color:#fff}
.pager{display:flex;flex-wrap:wrap;gap:12px;justify-content:flex-end;align-items:center;margin-top:12px}
.pager form{display:flex;gap:8px;align-items:center}.pager input[type=number]{width:80px}
@media print{body{background:#fff;color:#000}form,.actions,.pager,.pager form{display:none}h1{-webkit-text-fill-color:#000}.card,.stats b,th,.ok,.wait,.bad{color:#000;border-color:#ccc}}
</style>
</head>
<body>
<main>
  <header>
    <h1>Rekap Laporan Penstatusan Surat</h1>
    <div class="actions">
      <a class="btn" href="<?= $link(['export' => 'csv']) ?>">Unduh CSV</a>
      <button class="btn ghost" type="button" id="print">Cetak</button>
      <a class="btn ghost" href="<?= e(LOGOUT_URL) ?>">Keluar</a>
    </div>
  </header>

  <?php if ($error): ?><p class="card bad" role="alert"><?= e($error) ?></p><?php endif; ?>

  <section class="card">
    <form method="get">
      <label>Tanggal surat dari <input type="date" name="dari" value="<?= e($dari) ?>"></label>
      <label>Sampai <input type="date" name="sampai" value="<?= e($sampai) ?>"></label>
      <label>User ekspedisi
        <select name="eks"><?= $opt('', 'Semua', $eks) ?><?php foreach ($listEks as $o) echo $opt((string)$o['v'], (string)$o['n'], $eks); ?></select></label>
      <label>Hasil status
        <select name="status"><?= $opt('', 'Semua', $status) . $opt('__belum', 'Belum distatuskan', $status) ?><?php foreach ($listStatus as $o) echo $opt((string)$o['v'], (string)$o['v'], $status); ?></select></label>
      <div class="actions"><button class="btn">Tampilkan</button><a class="btn ghost" href="?">Reset</a></div>
    </form>
  </section>

  <section class="card stats">
    <div><b><?= angka($sum['total']) ?></b>Total surat</div>
    <div><b><?= angka($sum['selesai']) ?></b>Sudah distatuskan</div>
    <div><b><?= angka($sum['belum']) ?></b>Belum distatuskan</div>
    <div class="bad"><b><?= angka($sum['telat']) ?></b>Belum, lewat <?= SLA_HARI ?> hari</div>
    <div><b><?= $sum['rata'] === null ? '-' : angka($sum['rata'], 1) ?></b>Rata-rata hari proses</div>
  </section>

  <section class="card" id="kinerja">
    <h2>Kinerja per user ekspedisi</h2>
    <div class="wrap"><table>
      <tr><th>User</th><th>Total</th><th>Selesai</th><th>Belum</th><th>Terlambat</th><th>Rata-rata hari</th><th>Progres</th></tr>
      <?php foreach ($rekap as $r): $pct = (int)round($r['selesai'] / max(1, $r['total']) * 100); ?>
      <tr>
        <td><?= e($r['ekspedisi'] ?? 'Tanpa user') ?></td><td><?= angka($r['total']) ?></td><td><?= angka($r['selesai']) ?></td>
        <td><?= angka($r['belum']) ?></td><td class="<?= $r['telat'] ? 'bad' : '' ?>"><?= angka($r['telat']) ?></td>
        <td><?= $r['rata'] === null ? '-' : angka($r['rata'], 1) ?></td>
        <td><progress max="100" value="<?= $pct ?>"></progress> <?= $pct ?>%</td>
      </tr>
      <?php endforeach; ?>
    </table></div>
    <?php pager('kpage', $kpage, $kpages, $qs, 'kinerja'); ?>
  </section>

  <section class="card" id="daftar">
    <h2>Daftar surat</h2>
    <div class="wrap"><table>
      <tr><th>No</th><th>Nopol</th><th>Alamat</th><th>PKB</th><th>Tanggal surat</th><th>User ekspedisi</th><th>Tanggal penstatusan</th><th>Hasil status</th><th>Lokasi</th></tr>
      <?php $no = ($page - 1) * PER_PAGE; foreach ($rows as $r): ?>
      <tr>
        <td><?= angka(++$no) ?></td>
        <td><?= e($r['nopol']) ?></td>
        <?php $alamat = implode(', ', array_filter([$r['alamat'], $r['desa'], $r['kecamatan']])); ?>
        <td title="<?= e($alamat) ?>"><?= e(mb_strimwidth($alamat, 0, ALAMAT_MAKS, '...', 'UTF-8')) ?></td>
        <td><?= e(is_numeric($r['pkb']) ? angka($r['pkb']) : $r['pkb']) ?></td><td><?= e(tgl($r['tgl_surat'])) ?></td><td><?= e($r['ekspedisi'] ?? '-') ?></td>
        <td><?= e(tgl($r['tgl_status'])) ?></td>
        <td class="<?= $r['telat'] ? 'bad' : ($r['status'] ? 'ok' : 'wait') ?>"><?= e($r['status'] ?: ($r['telat'] ? 'Terlambat distatuskan' : 'Belum distatuskan')) ?></td>
        <td><?php if ((float)$r['latitude'] && (float)$r['longitude']): ?><a href="<?= e('https://www.google.com/maps?q=' . (float)$r['latitude'] . ',' . (float)$r['longitude']) ?>" target="_blank" rel="noopener noreferrer" class="peta" title="Buka di Google Maps" aria-label="Buka lokasi <?= e($r['nopol']) ?> di Google Maps"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 21s-7-6.2-7-11.5a7 7 0 0 1 14 0C19 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/></svg></a><?php else: ?>-<?php endif; ?></td>
      </tr>
      <?php endforeach; ?>
      <?php if (!$rows && !$error): ?><tr><td colspan="9">Tidak ada surat pada filter ini. Perlebar rentang tanggal atau tekan Reset.</td></tr><?php endif; ?>
    </table></div>
    <?php pager('page', $page, $pages, $qs, 'daftar'); ?>
  </section>
</main>
<script nonce="<?= $nonce ?>">
document.getElementById('print').addEventListener('click', function () { window.print(); });
</script>
</body>
</html>