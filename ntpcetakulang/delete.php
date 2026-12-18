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

// Hanya superadmin yang boleh menghapus user
$is_superadmin  = isset($_SESSION['login']['role']) && $_SESSION['login']['role'] == 'superadmin';
$username_login = $_SESSION['login']['username'] ?? '';
if (!$is_superadmin) {
    selesai('failed', 'Anda tidak memiliki akses untuk menghapus user');
}

$id = (int) ($_GET['id'] ?? 0);

// Ambil data user yang akan dihapus
$cek = mysqli_prepare($connection, "SELECT username FROM user WHERE id = ?");
mysqli_stmt_bind_param($cek, 'i', $id);
mysqli_stmt_execute($cek);
$target = mysqli_fetch_assoc(mysqli_stmt_get_result($cek));

if (!$target) {
    selesai('failed', 'User tidak ditemukan');
}

// Akun yang sedang dipakai tidak boleh dihapus
if ($target['username'] === $username_login) {
    selesai('failed', 'Akun yang sedang dipakai tidak dapat dihapus');
}

// User yang masih punya data NTP Cetak Ulang tidak boleh dihapus (berelasi ke tabel ntpcetakulang)
$cek_data = mysqli_prepare($connection, "SELECT COUNT(*) AS total FROM ntpcetakulang WHERE user_id = ? OR ekspedisi_id = ?");
mysqli_stmt_bind_param($cek_data, 'ss', $target['username'], $target['username']);
mysqli_stmt_execute($cek_data);
$jumlah = mysqli_fetch_assoc(mysqli_stmt_get_result($cek_data))['total'];
if ($jumlah > 0) {
    selesai('failed', 'User tidak bisa dihapus karena masih memiliki ' . $jumlah . ' data NTP Cetak Ulang');
}

$stmt = mysqli_prepare($connection, "DELETE FROM user WHERE id = ?");
mysqli_stmt_bind_param($stmt, 'i', $id);

try {
    $ok = mysqli_stmt_execute($stmt);
} catch (Throwable $e) {
    selesai('failed', 'User tidak bisa dihapus: ' . $e->getMessage());
}

if ($ok && mysqli_stmt_affected_rows($stmt) > 0) {
    selesai('success', 'Berhasil menghapus data');
} else {
    selesai('failed', mysqli_stmt_error($stmt) ?: 'Data tidak ditemukan');
}
