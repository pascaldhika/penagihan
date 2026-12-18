<?php
require_once '../helper/auth.php';
isLogin();
require_once '../helper/connection.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'media_helper.php';

$folder_foto = 'uploads/';
$id = (int) ($_GET['id'] ?? 0);

function kembali($status, $pesan, $id) {
    $_SESSION['info'] = ['status' => $status, 'message' => $pesan];
    header('Location: edit.php?id=' . $id);
    exit;
}

// Hanya superadmin yang boleh menghapus foto/video
$is_superadmin = isset($_SESSION['login']['role']) && $_SESSION['login']['role'] == 'superadmin';
if (!$is_superadmin) {
    kembali('failed', 'Anda tidak memiliki akses untuk menghapus foto atau video', $id);
}

// Hanya nama file (tanpa path) yang diterima
$nama_file_hapus = basename($_GET['nama_file'] ?? '');

$stmt = mysqli_prepare($connection, "SELECT foto FROM sosialisasi WHERE id = ?");
mysqli_stmt_bind_param($stmt, 'i', $id);
mysqli_stmt_execute($stmt);
$row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$row) {
    kembali('failed', 'Data tidak ditemukan', $id);
}

$list_foto = daftar_media($row['foto']);

// Hanya file yang memang tercatat di data ini yang boleh dihapus
$key = array_search($nama_file_hapus, $list_foto, true);
if ($nama_file_hapus === '' || $key === false) {
    kembali('failed', 'File tidak ditemukan pada data ini', $id);
}
unset($list_foto[$key]);

$json_baru = json_encode(array_values($list_foto));
$upd = mysqli_prepare($connection, "UPDATE sosialisasi SET foto = ? WHERE id = ?");
mysqli_stmt_bind_param($upd, 'si', $json_baru, $id);
mysqli_stmt_execute($upd);

$path = $folder_foto . $nama_file_hapus;
if (is_file($path)) {
    unlink($path);
}

kembali('success', '✅ File berhasil dihapus!', $id);
