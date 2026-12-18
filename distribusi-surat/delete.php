<?php
require_once '../helper/auth.php';
isLogin();
require_once '../helper/connection.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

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

$stmt = mysqli_prepare($connection, "DELETE FROM distribusisurat WHERE id = ?");
mysqli_stmt_bind_param($stmt, 'i', $id);
mysqli_stmt_execute($stmt);

if (mysqli_stmt_affected_rows($stmt) > 0) {
    selesai('success', 'Berhasil menghapus data');
} else {
    selesai('failed', mysqli_stmt_error($stmt) ?: 'Data tidak ditemukan');
}
