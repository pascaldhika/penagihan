<?php
declare(strict_types=1);

require_once '../helper/auth.php';
require_once '../helper/connection.php';
isLogin();
requireRole(['ekspedisi']);

date_default_timezone_set('Asia/Jakarta');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data: blob:; frame-ancestors 'none'; base-uri 'self'; form-action 'self'");
header("Permissions-Policy: geolocation=(self), camera=(self)");

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

/* =========================================================================
 * KONFIGURASI
 * ========================================================================= */
const TABEL = 'ntpcetakulang';
const KOLOM = [
    'id'       => 'id',
    'user_id'  => 'user_id',
    'nopol'    => 'nopol',
    'status' => 'status',
    'no_hp'    => 'no_hp',
    'foto'     => 'foto',
    'lat'      => 'latitude',
    'lng'      => 'longitude',
    'akurasi'  => 'akurasi_gps',
    'tanggal_dl'   => 'tanggal_dl',
    'ekspedisi_id' => 'ekspedisi_id'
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

const HALAMAN_DAFTAR = 'index.php';
const DIR_FOTO = __DIR__ . '/../ntpcetakulang/uploads';   // root_project/ntpcetakulang/uploads
const MAKS_FOTO      = 5 * 1024 * 1024;              // 5 MB
const MAKS_JUMLAH_FOTO = 5;

const STATUS_OPSI = ['Dimiliki', 'Lapor Jual', 'Blokir Bank', 'Alamat Tidak Jelas', 'Pindah Alamat', 'Rumah Kosong', 'Ditarik Leasing'];

/* ---------- Helper ---------- */
function h(?string $v): string
{
    return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function ident(string $v): string
{
    if (!preg_match('/^[A-Za-z0-9_]+$/', $v)) {
        throw new RuntimeException('Konfigurasi tabel/kolom tidak valid.');
    }
    return '`' . $v . '`';
}

function identDb(string $v): string
{
    if (!preg_match('/^[A-Za-z0-9_-]+$/', $v)) {
        throw new RuntimeException('Konfigurasi database tidak valid.');
    }
    return '`' . $v . '`';
}

function tglIndo(?string $tgl): string
{
    $t = $tgl ? strtotime($tgl) : false;
    if ($t === false) {
        return (string)$tgl;
    }
    $hari  = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
    $bulan = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    return $hari[(int)date('w', $t)] . ', ' . date('j', $t) . ' ' . $bulan[(int)date('n', $t)] . ' ' . date('Y', $t);
}

function labelKolom(string $k): string
{
    return ucwords(str_replace('_', ' ', $k));
}

function redirect(string $url): never
{
    header('Location: ' . $url);
    exit;
}

/** Ubah struktur $_FILES (tunggal maupun foto[]) menjadi daftar file yang rapi. */
function normalisasiFiles(?array $f): array
{
    if (!$f) return [];
    $out = [];
    foreach ((array)$f['name'] as $i => $_) {
        $pick = static fn(string $k) => is_array($f[$k]) ? $f[$k][$i] : $f[$k];
        if ($pick('error') === UPLOAD_ERR_NO_FILE) continue;
        $out[] = ['tmp_name' => $pick('tmp_name'), 'error' => $pick('error'), 'size' => $pick('size')];
    }
    return $out;
}

/* ---------- Data awal ---------- */
$user     = currentUser();
$nama     = (string)($user['nama'] ?? $user['name'] ?? $user['username'] ?? 'Kurir');
$username = trim((string)($_SESSION['username'] ?? $user['username'] ?? ''));
$uid  = userId();

$id = (string)($_POST['id'] ?? $_GET['id'] ?? '');
if ($username === '' || $id === '' || strlen($id) > 40) {
    redirect(HALAMAN_DAFTAR);
}

if (empty($_SESSION['csrf_dl'])) {
    $_SESSION['csrf_dl'] = bin2hex(random_bytes(32));
}
$csrf = (string)$_SESSION['csrf_dl'];

$T  = ident(TABEL);
$cI = ident(KOLOM['id']);
$cE = ident(KOLOM['ekspedisi_id']);
$cH = ident(KOLOM['status']);
$cP = ident(KOLOM['nopol']);

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$row   = null;
$error = '';

try {
    // 1) Surat dari database utama, hanya milik user yang login
    $st = $connection->prepare(
        "SELECT d.* FROM $T d WHERE d.$cI = ? AND d.$cE = ? LIMIT 1"
    );
    $st->bind_param('ss', $id, $username);
    $st->execute();
    $row = $st->get_result()->fetch_assoc();
    $st->close();

    // 2) Nama & alamat dari database kendaraan (koneksi terpisah)
    if ($row) {
        $V  = ident(TABEL_VEHICLES);
        $vP = ident(KOLOM_VEHICLES['nopol']);
        $vN = ident(KOLOM_VEHICLES['nama']);
        $vA = ident(KOLOM_VEHICLES['alamat']);
        $vR = ident(KOLOM_VEHICLES['rt']);
        $vW = ident(KOLOM_VEHICLES['rw']);
        $vD = ident(KOLOM_VEHICLES['desa']);
        $vK = ident(KOLOM_VEHICLES['kecamatan']);

        // Alamat lengkap: "address, RT 02, RW 01" (bagian kosong dilewati)
        $alamatExpr = "CONCAT_WS(', ',
            NULLIF(TRIM(v.$vA), ''),
            CASE WHEN NULLIF(TRIM(v.$vR), '') IS NULL THEN NULL ELSE CONCAT('RT ', LPAD(TRIM(v.$vR), 2, '0')) END,
            CASE WHEN NULLIF(TRIM(v.$vW), '') IS NULL THEN NULL ELSE CONCAT('RW ', LPAD(TRIM(v.$vW), 2, '0')) END
        )";

        $plat = str_replace(' ', '', (string)$row[KOLOM['nopol']]);
        $dbV  = koneksiVehicles();
        $st   = $dbV->prepare(
            "SELECT v.$vN AS _nama, $alamatExpr AS _alamat,
                    v.$vD AS _desa, v.$vK AS _kecamatan
             FROM $V v
             WHERE v.$vP = ?
             LIMIT 1"
        );
        $st->bind_param('s', $plat);
        $st->execute();
        $kendaraan = $st->get_result()->fetch_assoc();
        $st->close();
        $dbV->close();

        // Gabungkan; jika nopol tidak ditemukan, isinya kosong
        $row += $kendaraan ?: ['_nama' => '', '_alamat' => '', '_desa' => '', '_kecamatan' => ''];
    }
} catch (Throwable $ex) {
    error_log('[isi_status] ' . $ex->getMessage());
    $row   = null;
    $error = 'Data surat belum bisa dimuat. Coba muat ulang halaman.';
}

if ($error === '' && !$row) {
    redirect(HALAMAN_DAFTAR);
}
// Sudah pernah diisi: kembali ke daftar
if ($row && trim((string)($row[KOLOM['status']] ?? '')) !== '') {
    redirect(HALAMAN_DAFTAR);
}

$status = '';
$hp     = '';

/* ---------- Proses simpan ---------- */
if ($error === '' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $fotoList = [];
    $fotoNama = [];
    try {
        if (!$_POST && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
            throw new RuntimeException('Ukuran foto terlalu besar. Coba ambil ulang fotonya.');
        }
        if (!hash_equals($csrf, (string)($_POST['csrf'] ?? ''))) {
            throw new RuntimeException('Sesi formulir tidak valid. Muat ulang halaman lalu coba lagi.');
        }

        // Status
        $status = (string)($_POST['status'] ?? '');
        if (!in_array($status, STATUS_OPSI, true)) {
            throw new RuntimeException('Pilih status kepemilikan.');
        }

        // No HP (opsional, tapi bila diisi harus valid)
        $hp = preg_replace('/[\s\-().]/', '', trim((string)($_POST['no_hp'] ?? ''))) ?? '';
        if ($hp !== '') {
            if (!preg_match('/^(?:\+62|62|0)(8[1-9][0-9]{7,11})$/', $hp, $m)) {
                throw new RuntimeException('Nomor HP tidak valid. Contoh: 081234567890.');
            }
            $hp = '0' . $m[1];
        }

        // GPS
        $lat = $_POST['lat'] ?? '';
        $lng = $_POST['lng'] ?? '';
        if (!is_numeric($lat) || !is_numeric($lng)
            || (float)$lat < -90 || (float)$lat > 90 || (float)$lng < -180 || (float)$lng > 180) {
            throw new RuntimeException('Lokasi GPS belum terambil. Tekan "Ambil ulang" dan izinkan akses lokasi.');
        }
        $lat = round((float)$lat, 7);
        $lng = round((float)$lng, 7);
        $akurasi = max(0, min(100000, (int)($_POST['acc'] ?? 0)));

        // Foto (bisa lebih dari satu)
        $files = normalisasiFiles($_FILES['foto'] ?? null);
        if (!$files) {
            throw new RuntimeException('Foto wajib diunggah.');
        }
        if (count($files) > MAKS_JUMLAH_FOTO) {
            throw new RuntimeException('Maksimal ' . MAKS_JUMLAH_FOTO . ' foto.');
        }
        if (!is_dir(DIR_FOTO) && !mkdir(DIR_FOTO, 0750, true)) {
            throw new RuntimeException('Folder penyimpanan foto tidak tersedia.');
        }

        foreach ($files as $f) {
            if ($f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) {
                throw new RuntimeException('Foto gagal diunggah. Coba lagi.');
            }
            if ($f['size'] > MAKS_FOTO) {
                throw new RuntimeException('Ukuran tiap foto maksimal 5 MB.');
            }
            $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
            if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true) || @getimagesize($f['tmp_name']) === false) {
                throw new RuntimeException('File harus berupa foto JPG, PNG, atau WebP.');
            }

            $namaFoto = date('Ymd_His') . '_' . preg_replace('/[^A-Za-z0-9]/', '', $id) . '_' . bin2hex(random_bytes(6)) . '.jpg';
            $tujuan   = DIR_FOTO . '/' . $namaFoto;

            $img = function_exists('imagecreatefromstring') ? @imagecreatefromstring((string)file_get_contents($f['tmp_name'])) : false;
            if ($img !== false) {
                $ok = imagejpeg($img, $tujuan, 85);
                imagedestroy($img);
            } else {
                $ok = move_uploaded_file($f['tmp_name'], $tujuan);
            }
            if (!$ok) {
                throw new RuntimeException('Foto gagal disimpan di server.');
            }
            $fotoList[]  = $tujuan;     // path lengkap (untuk pembersihan jika gagal)
            $fotoNama[]  = $namaFoto;   // nama file (untuk database)
        }
        $fotoJson = json_encode($fotoNama, JSON_UNESCAPED_SLASHES);

        // Update (atomik: hanya jika masih milik user & belum terisi)
        $sql = "UPDATE $T SET $cH = ?, " . ident(KOLOM['no_hp']) . " = ?, " . ident(KOLOM['foto']) . " = ?, "
             . ident(KOLOM['lat']) . " = ?, " . ident(KOLOM['lng']) . " = ?, " . ident(KOLOM['akurasi']) . " = ?, "
             . ident(KOLOM['tanggal_dl']) . " = NOW() WHERE $cI = ? AND $cE = ? AND ($cH IS NULL OR TRIM($cH) = '')";
        $up = $connection->prepare($sql);
        $up->bind_param('sssddiss', $status, $hp, $fotoJson, $lat, $lng, $akurasi, $id, $username);
        $up->execute();
        $affected = $up->affected_rows;
        $up->close();

        if ($affected < 1) {
            throw new RuntimeException('Surat ini sudah diisi atau tidak dapat diubah.');
        }

        unset($_SESSION['csrf_dl']);
        redirect(HALAMAN_DAFTAR . '?saved=1');
    } catch (RuntimeException $ex) {
        $error = $ex->getMessage();
        foreach ($fotoList as $p) { if (is_file($p)) @unlink($p); }
    } catch (Throwable $ex) {
        error_log('[isi_status] ' . $ex->getMessage());
        $error = 'Data belum bisa disimpan. Coba lagi.';
        foreach ($fotoList as $p) { if (is_file($p)) @unlink($p); }
    }
}

/* ---------- Siapkan tampilan detail ---------- */
$sembunyi = array_values(KOLOM); // kolom internal / yang diisi lewat form ini tidak ditampilkan
$nopol    = '';
$namaWp   = '';
$alamat   = '';
$detail   = [];

/* Kolom distribusisurat yang tidak ditampilkan di grid detail */
const KOLOM_DISEMBUNYIKAN = ['durasi', 'pkb', 'hari'];

$barisTiga = [];   // tambahkan di dekat $detail = [];

if ($row) {
    $nopol  = mb_strtoupper(trim((string)($row[KOLOM['nopol']] ?? '')));
    $namaWp = trim((string)($row['_nama'] ?? ''));
    $alamat = trim((string)($row['_alamat'] ?? ''));

    $skip = array_map('strtolower', array_merge(
        $sembunyi,
        KOLOM_DISEMBUNYIKAN,
        ['nama', 'alamat', '_nama', '_alamat', 'tanggal', 'desa', 'kecamatan', '_desa', '_kecamatan']
    ));

    foreach ($row as $k => $v) {
        if (in_array(strtolower((string)$k), $skip, true)) {
            continue;
        }
        $detail[labelKolom((string)$k)] = trim((string)$v);
    }

    // Satu baris, tiga kolom, masing-masing dengan label
    $barisTiga = [
        'Tanggal'   => tglIndo(trim((string)($row['tanggal'] ?? ''))),
        'Desa'      => trim((string)($row['_desa'] ?? '')),
        'Kecamatan' => trim((string)($row['_kecamatan'] ?? '')),
    ];
}

header("Content-Security-Policy: default-src 'self'; img-src 'self' data: blob: https://tile.openstreetmap.org https://*.tile.openstreetmap.org; frame-ancestors 'none'; base-uri 'self'; form-action 'self'");
?>

<!DOCTYPE html>
<html lang="id" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#f3f6fb">
    <meta name="robots" content="noindex, nofollow">
    <title>Isi Status &mdash; <?= h($nopol) ?></title>
    <script src="../assets/js/theme.js"></script>
    <link rel="stylesheet" href="../assets/css/ekspedisi.css">

    <link rel="stylesheet" href="../assets/vendor/leaflet/leaflet.css">
    <meta name="referrer" content="strict-origin-when-cross-origin">
</head>
<body>
    <header class="topbar">
        <div class="topbar-inner">
            <div class="who">
                <a href="<?= h(HALAMAN_DAFTAR) ?>" class="icon-btn icon-btn-theme" aria-label="Kembali ke daftar" title="Kembali">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="15 18 9 12 15 6"/></svg>
                </a>
                <div>
                    <p class="who-label">Isi status</p>
                    <p class="who-name"><?= h($nopol ?: '—') ?></p>
                </div>
            </div>
            <div class="top-actions">
                <button type="button" class="icon-btn icon-btn-theme" id="themeToggle" aria-label="Beralih ke tema gelap" aria-pressed="false" title="Ganti tema">
                    <svg class="i-moon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/></svg>
                    <svg class="i-sun" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>
                </button>
            </div>
        </div>
    </header>

    <main class="wrap">
        <?php if ($error !== ''): ?>
            <div class="notice err" role="alert"><?= h($error) ?></div>
        <?php endif; ?>

        <?php if ($row): ?>
        <!-- Informasi surat -->
        <section class="card info" aria-label="Informasi surat">
            <div class="card-top">
                <span class="plate"><?= h($nopol) ?: '&mdash;' ?></span>
            </div>
            <h2 class="name"><?= h($namaWp) ?: '&mdash;' ?></h2>
            <p class="addr">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 22s7-6.2 7-12a7 7 0 1 0-14 0c0 5.8 7 12 7 12z"/><circle cx="12" cy="10" r="2.5"/></svg>
                <span><?= h($alamat) ?: 'Alamat belum diisi' ?></span>
            </p>
            <dl class="info-row3">
                <?php foreach ($barisTiga as $label => $val): ?>
                    <div>
                        <dt><?= h($label) ?></dt>
                        <dd><?= $val !== '' ? h($val) : '&mdash;' ?></dd>
                    </div>
                <?php endforeach; ?>
            </dl>
            <?php if ($detail): ?>
            <dl class="info-grid">
                <?php foreach ($detail as $label => $val): ?>
                    <div>
                        <dt><?= h($label) ?></dt>
                        <dd><?= $val !== '' ? h($val) : '&mdash;' ?></dd>
                    </div>
                <?php endforeach; ?>
            </dl>
            <?php endif; ?>
        </section>

        <!-- Form -->
        <form id="dlForm" class="form" method="post" action="" enctype="multipart/form-data" novalidate>
            <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
            <input type="hidden" name="id" value="<?= h($id) ?>">
            <input type="hidden" name="lat" id="lat">
            <input type="hidden" name="lng" id="lng">
            <input type="hidden" name="acc" id="acc">

            <div class="field">
                <label class="label" for="status">Status kepemilikan <span class="req">*</span></label>
                <div class="select-wrap">
                    <select class="input select" id="status" name="status" required>
                        <option value="" disabled <?= $status === '' ? 'selected' : '' ?>>Pilih status…</option>
                        <?php foreach (STATUS_OPSI as $opt): ?>
                            <option value="<?= h($opt) ?>" <?= $status === $opt ? 'selected' : '' ?>><?= h($opt) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="6 9 12 15 18 9"/></svg>
                </div>
            </div>

            <div class="field">
                <label class="label" for="no_hp">No. HP <small>(opsional)</small></label>
                <input class="input" type="tel" id="no_hp" name="no_hp" value="<?= h($hp) ?>" inputmode="tel" placeholder="08xxxxxxxxxx" maxlength="20" autocomplete="off">
            </div>

            <div class="field">
                <span class="label">Foto lokasi <span class="req">*</span></span>
                <label class="photo" for="foto">
                    <span class="photo-empty" id="fotoEmpty">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/><circle cx="12" cy="13" r="4"/></svg>
                        Ambil / pilih foto
                    </span>
                </label>
                <div class="thumbs" id="fotoList" hidden></div>
                <input class="file-input" type="file" id="foto" name="foto[]" accept="image/*" multiple required>
                <p class="hint" id="fotoInfo">JPG, PNG, atau WebP. Maksimal 5 foto, otomatis dikecilkan sebelum diunggah.</p>
            </div>

            <div class="field">
                <span class="label">Lokasi GPS <span class="req">*</span></span>
                <div class="gps" id="gps" data-state="loading" role="status" aria-live="polite">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="3"/><path d="M12 2v3M12 19v3M2 12h3M19 12h3"/><circle cx="12" cy="12" r="8"/></svg>
                    <div class="gps-body">
                        <p class="gps-text" id="gpsText">Mengambil lokasi…</p>
                        <p class="gps-coord" id="gpsCoord"></p>
                    </div>
                    <button type="button" class="btn btn-ghost btn-sm" id="gpsRetry">Ambil ulang</button>
                </div>
                <button type="button" class="btn btn-ghost btn-sm" id="mapToggle" aria-expanded="false" aria-controls="mapPicker">
                    Pilih lokasi di peta
                </button>
                <div class="mappicker" id="mapPicker" hidden>
                    <div class="map" id="map" role="application" aria-label="Peta pilih lokasi"></div>
                    <p class="hint" id="mapHint">Ketuk peta atau geser pin untuk menentukan lokasi.</p>
                    <button type="button" class="btn btn-sm btn-use" id="mapUse" disabled>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 22s7-6.2 7-12a7 7 0 1 0-14 0c0 5.8 7 12 7 12z"/><polyline points="9 10 11 12 15 8"/></svg>
                        Gunakan lokasi ini
                    </button>
                </div>
            </div>

            <button type="submit" class="btn btn-primary btn-block" id="submitBtn">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
                Simpan Status
            </button>
        </form>
        <?php endif; ?>
    </main>

    <script src="../assets/vendor/leaflet/leaflet.js"></script>
    <script src="../assets/js/maps_picker.js"></script>
    <script src="../assets/js/isi_status.js"></script>
    <script>
        document.addEventListener('click', function (e) {
            const tombol = e.target.closest('#submitBtn');
            if (!tombol) return;

            const status = document.getElementById('status').value;
            // Status belum dipilih: biarkan validasi yang sudah ada menanganinya
            if (!status) return;

            const yakin = window.confirm(
                'Simpan status "' + status + '"?\n\nData yang sudah disimpan tidak bisa diubah lagi.'
            );

            if (!yakin) {
                e.preventDefault();
                e.stopImmediatePropagation();
            }
        }, true);
    </script>

</body>
</html>