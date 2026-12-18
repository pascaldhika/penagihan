<?php
require_once '../helper/auth.php';
isLogin();
require_once '../helper/connection.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'media_helper.php';

$folder = 'uploads/';

function selesai($status, $pesan) {
    $_SESSION['info'] = ['status' => $status, 'message' => $pesan];
    header('Location: ./index.php');
    exit;
}

// Hanya superadmin yang boleh menghapus data
$is_superadmin = isset($_SESSION['login']['role']) && $_SESSION['login']['role'] == 'superadmin';
if (!$is_superadmin) {
    selesai('failed', 'Anda tidak memiliki akses untuk menghapus data');
}

$id = (int) ($_GET['id'] ?? 0);

// Ambil daftar file agar file fisiknya (terutama video besar) ikut dihapus
$cek = mysqli_prepare($connection, "SELECT foto FROM sosialisasi WHERE id = ?");
mysqli_stmt_bind_param($cek, 'i', $id);
mysqli_stmt_execute($cek);
$data = mysqli_fetch_assoc(mysqli_stmt_get_result($cek));

if (!$data) {
    selesai('failed', 'Data tidak ditemukan');
}

$stmt = mysqli_prepare($connection, "DELETE FROM sosialisasi WHERE id = ?");
mysqli_stmt_bind_param($stmt, 'i', $id);
mysqli_stmt_execute($stmt);

if (mysqli_stmt_affected_rows($stmt) > 0) {
    foreach (daftar_media($data['foto']) as $f) {
        $path = $folder . $f;
        if (is_file($path)) {
            unlink($path);
        }
    }
    selesai('success', 'Berhasil menghapus data');
} else {
    selesai('failed', mysqli_stmt_error($stmt) ?: 'Data tidak ditemukan');
}
