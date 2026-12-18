<?php
require_once '../helper/auth.php';
isLogin();
require_once '../helper/connection.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require '../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

// Hanya superadmin yang boleh upload data
$is_superadmin = isset($_SESSION['login']['role']) && $_SESSION['login']['role'] == 'superadmin';
if (!$is_superadmin) {
    $_SESSION['info'] = ['status' => 'failed', 'message' => 'Anda tidak memiliki akses untuk menambah data.'];
    header('Location: ./index.php');
    exit;
}

// Helper: kembali ke halaman upload dengan pesan gagal
function gagal($pesan) {
    $_SESSION['info'] = ['status' => 'failed', 'message' => $pesan];
    header('Location: ./create.php');
    exit;
}

// Helper: ubah nilai sel Excel menjadi tanggal Y-m-d (null jika tidak valid)
function parse_tanggal($v) {
    if ($v === null || $v === '') return null;

    // Sel bertipe tanggal di Excel (angka serial)
    if (is_numeric($v)) {
        try {
            return ExcelDate::excelToDateTimeObject($v)->format('Y-m-d');
        } catch (Throwable $e) {
            return null;
        }
    }

    // Teks tanggal, format Indonesia (dd/mm/yyyy) diutamakan
    $v = trim((string) $v);
    foreach (['j/n/Y', 'j-n-Y', 'Y-m-d', 'j.n.Y'] as $format) {
        $dt  = DateTime::createFromFormat('!' . $format, $v);
        $err = DateTime::getLastErrors();
        if ($dt && (!$err || ($err['warning_count'] == 0 && $err['error_count'] == 0))) {
            return $dt->format('Y-m-d');
        }
    }
    return null;
}

// Helper: ubah nilai sel menjadi teks id (NIP/username). Angka besar dari Excel diubah tanpa notasi ilmiah
function teks_id($v) {
    if (is_int($v) || is_float($v)) return sprintf('%.0f', $v);
    return trim((string) $v);
}

// Helper: ubah nilai sel menjadi angka (mendukung "4.930.000" atau "Rp 4.930.000,50")
function parse_angka($v) {
    if ($v === null || $v === '') return 0;
    if (is_numeric($v)) return (float) $v;
    $v = preg_replace('/[^0-9,.\-]/', '', (string) $v);
    $v = str_replace('.', '', $v);
    $v = str_replace(',', '.', $v);
    return is_numeric($v) ? (float) $v : null;
}

if (!isset($_POST['upload']) || !isset($_FILES['file_excel'])) {
    gagal('Tidak ada file yang diupload.');
}

$file_name = $_FILES['file_excel']['name'];
$file_tmp  = $_FILES['file_excel']['tmp_name'];
$file_size = $_FILES['file_excel']['size'];

if ($_FILES['file_excel']['error'] !== UPLOAD_ERR_OK) {
    gagal('Upload file gagal, silakan coba lagi.');
}

// Validasi ekstensi dan ukuran (maks 2MB)
$ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
if (!in_array($ext, ['xls', 'xlsx'])) {
    gagal('Hanya file Excel (.xls / .xlsx) yang diperbolehkan!');
}
if ($file_size > 2 * 1024 * 1024) {
    gagal('Ukuran file maksimal 2MB!');
}

// Baca file Excel
try {
    $spreadsheet = IOFactory::load($file_tmp);
} catch (Throwable $e) {
    gagal('File tidak valid atau rusak!');
}

// Nilai mentah: tanggal Excel berupa angka serial, formula dihitung
$sheet = $spreadsheet->getActiveSheet()->toArray(null, true, false, false);

// Daftar username yang terdaftar (kolom NIP Petugas harus cocok, karena berelasi ke tabel user)
$daftar_user = [];
$res_user = mysqli_query($connection, "SELECT username FROM user");
while ($u = mysqli_fetch_assoc($res_user)) {
    $daftar_user[strtolower($u['username'])] = $u['username'];
}

// Validasi seluruh baris lebih dulu
$baris_valid = [];
$errors      = [];

foreach ($sheet as $key => $row) {
    if ($key == 0) continue; // lewati header

    $no_baris = $key + 1;

    // Lewati baris yang benar-benar kosong
    $kosong = true;
    foreach ($row as $cell) {
        if ($cell !== null && trim((string) $cell) !== '') { $kosong = false; break; }
    }
    if ($kosong) continue;

    $tanggal   = parse_tanggal($row[0] ?? null);
    $nopol     = strtoupper(trim((string) ($row[1] ?? '')));
    $nama      = trim((string) ($row[2] ?? ''));
    $alamat    = trim((string) ($row[3] ?? ''));
    $kecamatan = trim((string) ($row[4] ?? ''));
    $desa      = trim((string) ($row[5] ?? ''));
    $pkb       = parse_angka($row[6] ?? null);
    $petugas_t = teks_id($row[7] ?? '');
    $petugas   = strtolower($petugas_t);

    // Hari Pengembalian dan Hasil DL boleh kosong
    $hari_raw = $row[8] ?? null;
    $hari     = parse_tanggal($hari_raw);
    $hari_isi = ($hari_raw !== null && trim((string) $hari_raw) !== '');
    $hasil_dl = trim((string) ($row[9] ?? ''));

    if ($tanggal === null)                   $errors[] = "Baris $no_baris: tanggal tidak valid";
    elseif ($nopol === '')                   $errors[] = "Baris $no_baris: nopol kosong";
    elseif ($pkb === null)                   $errors[] = "Baris $no_baris: PKB bukan angka";
    elseif (!isset($daftar_user[$petugas]))  $errors[] = "Baris $no_baris: petugas '" . $petugas_t . "' tidak terdaftar";
    elseif ($hari_isi && $hari === null)     $errors[] = "Baris $no_baris: hari pengembalian tidak valid";
    else {
        $baris_valid[] = [$tanggal, $nopol, $nama, $alamat, $kecamatan, $desa, (string) $pkb, $daftar_user[$petugas], $hari, $hasil_dl];
    }
}

// Jika ada baris bermasalah, tidak ada data yang disimpan
if (count($errors) > 0) {
    $tampil = array_slice($errors, 0, 5);
    $sisa   = count($errors) - count($tampil);
    $pesan  = 'Upload dibatalkan. ' . implode('; ', $tampil) . ($sisa > 0 ? "; dan $sisa kesalahan lainnya" : '') . '.';
    gagal($pesan);
}

if (count($baris_valid) == 0) {
    gagal('Tidak ada data yang bisa diupload. Periksa isi file Excel.');
}

// Simpan semua baris dalam satu transaksi
$sql  = "INSERT INTO distribusisurat (tanggal, nopol, nama, alamat, kecamatan, desa, pkb, user_id, hari, hasil_dl)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
$stmt = mysqli_prepare($connection, $sql);

mysqli_begin_transaction($connection);
try {
    foreach ($baris_valid as $b) {
        mysqli_stmt_bind_param($stmt, 'ssssssssss', $b[0], $b[1], $b[2], $b[3], $b[4], $b[5], $b[6], $b[7], $b[8], $b[9]);
        if (!mysqli_stmt_execute($stmt)) {
            throw new Exception(mysqli_stmt_error($stmt));
        }
    }
    mysqli_commit($connection);
} catch (Throwable $e) {
    mysqli_rollback($connection);
    gagal('Gagal menyimpan data: ' . $e->getMessage());
}

// Simpan salinan file Excel (nama acak) untuk arsip
$folder_excel = 'uploads/excel/';
if (!is_dir($folder_excel)) {
    mkdir($folder_excel, 0755, true);
}
move_uploaded_file($file_tmp, $folder_excel . uniqid() . '.' . $ext);

$_SESSION['info'] = [
    'status'  => 'success',
    'message' => '✅ ' . count($baris_valid) . ' data berhasil diupload!'
];
header('Location: ./index.php');
exit;
