<?php
require_once '../helper/auth.php';
isLogin();
require_once '../helper/connection.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$folder_foto = 'uploads/';

$is_superadmin  = isset($_SESSION['login']['role']) && $_SESSION['login']['role'] == 'superadmin';
$username_login = $_SESSION['login']['username'] ?? '';

$id = (int) ($_GET['id'] ?? 0);

function kembali($status, $pesan, $id) {
    $_SESSION['info'] = ['status' => $status, 'message' => $pesan];
    header('Location: edit.php?id=' . $id);
    exit;
}

// Hanya nama file (tanpa path) yang diterima
$nama_file_hapus = basename($_GET['nama_file'] ?? '');

// 1. Ambil data: superadmin boleh semua, petugas lain hanya datanya sendiri
$sql  = "SELECT user_id, foto FROM distribusisurat WHERE id = ?" . ($is_superadmin ? "" : " AND user_id = ?");
$stmt = mysqli_prepare($connection, $sql);
if ($is_superadmin) {
    mysqli_stmt_bind_param($stmt, 'i', $id);
} else {
    mysqli_stmt_bind_param($stmt, 'is', $id, $username_login);
}
mysqli_stmt_execute($stmt);
$row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$row) {
    kembali('failed', 'Data tidak ditemukan atau Anda tidak berhak mengubahnya', $id);
}

$list_foto = json_decode((string) $row['foto'], true);
if (!is_array($list_foto)) {
    $list_foto = trim((string) $row['foto']) !== '' ? [basename($row['foto'])] : [];
}

// 2. Hanya foto yang memang tercatat di data ini yang boleh dihapus
$key = array_search($nama_file_hapus, $list_foto, true);
if ($nama_file_hapus === '' || $key === false) {
    kembali('failed', 'Foto tidak ditemukan pada data ini', $id);
}
unset($list_foto[$key]);

// 3. Simpan kembali daftar foto sebagai JSON
$json_baru = json_encode(array_values($list_foto));
$upd = mysqli_prepare($connection, "UPDATE distribusisurat SET foto = ? WHERE id = ?");
mysqli_stmt_bind_param($upd, 'si', $json_baru, $id);
mysqli_stmt_execute($upd);

// 4. Hapus file fisik
$path = $folder_foto . $nama_file_hapus;
if (is_file($path)) {
    unlink($path);
}

kembali('success', '✅ Foto berhasil dihapus!', $id);
