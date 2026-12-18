<?php
require_once '../helper/auth.php';
isLogin();
require_once '../helper/connection.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$is_superadmin  = isset($_SESSION['login']['role']) && $_SESSION['login']['role'] == 'superadmin';
$username_login = $_SESSION['login']['username'] ?? '';

function selesai($status, $pesan, $tujuan = './index.php') {
    $_SESSION['info'] = ['status' => $status, 'message' => $pesan];
    header('Location: ' . $tujuan);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ./index.php');
    exit;
}

$id       = (int) ($_POST['id'] ?? 0);
$nama     = trim($_POST['nama'] ?? '');
$password = $_POST['password'] ?? '';
$role_in  = $_POST['role'] ?? '';

// Ambil data user yang akan diubah
$cek = mysqli_prepare($connection, "SELECT id, username, role FROM user WHERE id = ?");
mysqli_stmt_bind_param($cek, 'i', $id);
mysqli_stmt_execute($cek);
$target = mysqli_fetch_assoc(mysqli_stmt_get_result($cek));

if (!$target) {
    selesai('failed', 'Data tidak ditemukan');
}

$akun_sendiri = ($target['username'] === $username_login);

// User biasa hanya boleh mengubah akunnya sendiri
if (!$is_superadmin && !$akun_sendiri) {
    selesai('failed', 'Anda tidak berhak mengubah user ini');
}

if ($nama === '') {
    selesai('failed', 'Nama wajib diisi', './edit.php?id=' . $id);
}

// Role hanya bisa diubah superadmin, dan tidak untuk akunnya sendiri
$role = $target['role'];
if ($is_superadmin && !$akun_sendiri) {
    if (!in_array($role_in, array_keys(ROLE_HOME), true)) {
        selesai('failed', 'Role tidak valid', './edit.php?id=' . $id);
    }
    $role = $role_in;
}

if ($password !== '') {
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = mysqli_prepare($connection, "UPDATE user SET nama = ?, password = ?, role = ? WHERE id = ?");
    mysqli_stmt_bind_param($stmt, 'sssi', $nama, $hash, $role, $id);
} else {
    $stmt = mysqli_prepare($connection, "UPDATE user SET nama = ?, role = ? WHERE id = ?");
    mysqli_stmt_bind_param($stmt, 'ssi', $nama, $role, $id);
}

if (mysqli_stmt_execute($stmt)) {
    // Jika mengubah akun sendiri, nama di navbar ikut diperbarui
    if ($akun_sendiri) {
        $_SESSION['login']['nama'] = $nama;
    }
    selesai('success', 'Berhasil mengubah data');
} else {
    selesai('failed', mysqli_stmt_error($stmt), './edit.php?id=' . $id);
}
