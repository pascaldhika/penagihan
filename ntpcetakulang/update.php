<?php
require_once '../helper/auth.php';
isLogin();
require_once '../helper/connection.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$is_superadmin = isset($_SESSION['login']['role']) && $_SESSION['login']['role'] == 'superadmin';

function selesai($status, $pesan, $tujuan = './index.php') {
    $_SESSION['info'] = ['status' => $status, 'message' => $pesan];
    header('Location: ' . $tujuan);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ./index.php');
    exit;
}

// Hanya superadmin yang boleh mengubah data upload
if (!$is_superadmin) {
    selesai('failed', 'Hanya superadmin yang dapat mengubah data');
}

$id        = (int) ($_POST['id'] ?? 0);
$tanggal   = trim($_POST['tanggal'] ?? '');
$nopol     = strtoupper(trim($_POST['nopol'] ?? ''));
$nama      = trim($_POST['nama'] ?? '');
$alamat    = trim($_POST['alamat'] ?? '');
$kecamatan = trim($_POST['kecamatan'] ?? '');
$desa      = trim($_POST['desa'] ?? '');
$pkb       = str_replace(',', '.', trim($_POST['pkb'] ?? '0'));
$user_id   = trim($_POST['user_id'] ?? '');
$ekspedisi = trim($_POST['ekspedisi_id'] ?? '');

// Validasi
$dt = DateTime::createFromFormat('Y-m-d', $tanggal);
if (!$dt || $dt->format('Y-m-d') !== $tanggal) {
    selesai('failed', 'Tanggal tidak valid', './edit.php?id=' . $id);
}
if ($nopol === '') {
    selesai('failed', 'Nopol wajib diisi', './edit.php?id=' . $id);
}
if (!is_numeric($pkb)) {
    selesai('failed', 'PKB harus berupa angka', './edit.php?id=' . $id);
}

// Pastikan data ada
$cek = mysqli_prepare($connection, "SELECT id FROM ntpcetakulang WHERE id = ?");
mysqli_stmt_bind_param($cek, 'i', $id);
mysqli_stmt_execute($cek);
if (mysqli_num_rows(mysqli_stmt_get_result($cek)) === 0) {
    selesai('failed', 'Data tidak ditemukan');
}

// Petugas harus username yang terdaftar (berelasi ke tabel user)
$cek_user = mysqli_prepare($connection, "SELECT username FROM user WHERE username = ?");
mysqli_stmt_bind_param($cek_user, 's', $user_id);
mysqli_stmt_execute($cek_user);
if (mysqli_num_rows(mysqli_stmt_get_result($cek_user)) === 0) {
    selesai('failed', 'Petugas tidak terdaftar', './edit.php?id=' . $id);
}

// Ekspedisi boleh kosong; jika diisi harus user ber-role ekspedisi
if ($ekspedisi === '') {
    $ekspedisi = null;
} else {
    $cek_eks = mysqli_prepare($connection, "SELECT username FROM user WHERE username = ? AND role = 'ekspedisi'");
    mysqli_stmt_bind_param($cek_eks, 's', $ekspedisi);
    mysqli_stmt_execute($cek_eks);
    if (mysqli_num_rows(mysqli_stmt_get_result($cek_eks)) === 0) {
        selesai('failed', 'Ekspedisi tidak terdaftar', './edit.php?id=' . $id);
    }
}

// Hanya kolom data upload yang diubah di sini.
// Kolom hasil tindak lanjut (no_hp, tanggal_dl, status, foto, GPS) tidak disentuh.
$sql  = "UPDATE ntpcetakulang
         SET tanggal = ?, nopol = ?, nama = ?, alamat = ?, kecamatan = ?, desa = ?, pkb = ?, user_id = ?, ekspedisi_id = ?
         WHERE id = ?";
$stmt = mysqli_prepare($connection, $sql);
mysqli_stmt_bind_param($stmt, 'sssssssssi', $tanggal, $nopol, $nama, $alamat, $kecamatan, $desa, $pkb, $user_id, $ekspedisi, $id);

if (mysqli_stmt_execute($stmt)) {
    selesai('success', 'Berhasil mengubah data');
} else {
    selesai('failed', mysqli_stmt_error($stmt));
}
