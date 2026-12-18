<?php
require_once '../helper/auth.php';
isLogin();
require_once '../helper/connection.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Folder foto. Samakan dengan folder yang dipakai halaman tindak lanjut.
$folder_foto = 'uploads/';

$id = (int) ($_GET['id'] ?? 0);

function kembali($status, $pesan, $id) {
    $_SESSION['info'] = ['status' => $status, 'message' => $pesan];
    header('Location: edit.php?id=' . $id);
    exit;
}

// Foto hasil tindak lanjut pihak lain hanya boleh dihapus superadmin
$is_superadmin = isset($_SESSION['login']['role']) && $_SESSION['login']['role'] == 'superadmin';
if (!$is_superadmin) {
    kembali('failed', 'Anda tidak memiliki akses untuk menghapus foto', $id);
}

// Hanya nama file (tanpa path) yang diterima
$nama_file_hapus = basename($_GET['nama_file'] ?? '');

// 1. Ambil daftar foto (JSON) dari database
$stmt = mysqli_prepare($connection, "SELECT foto FROM ntpcetakulang WHERE id = ?");
mysqli_stmt_bind_param($stmt, 'i', $id);
mysqli_stmt_execute($stmt);
$row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$row) {
    kembali('failed', 'Data tidak ditemukan', $id);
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
$upd = mysqli_prepare($connection, "UPDATE ntpcetakulang SET foto = ? WHERE id = ?");
mysqli_stmt_bind_param($upd, 'si', $json_baru, $id);
mysqli_stmt_execute($upd);

// 4. Hapus file fisik
$path = $folder_foto . $nama_file_hapus;
if (is_file($path)) {
    unlink($path);
}

kembali('success', '✅ Foto berhasil dihapus!', $id);
