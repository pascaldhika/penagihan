<?php
require_once '../helper/auth.php';
isLogin();
require_once '../helper/connection.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function selesai($status, $pesan, $tujuan = './index.php') {
    $_SESSION['info'] = ['status' => $status, 'message' => $pesan];
    header('Location: ' . $tujuan);
    exit;
}

// Hanya superadmin yang boleh menambah user
$is_superadmin = isset($_SESSION['login']['role']) && $_SESSION['login']['role'] == 'superadmin';
if (!$is_superadmin) {
    selesai('failed', 'Anda tidak memiliki akses untuk menambah user');
}

$username = trim($_POST['username'] ?? '');
$nama     = trim($_POST['nama'] ?? '');
$password = $_POST['password'] ?? '';
$role     = $_POST['role'] ?? '';

// Validasi
if ($username === '' || $nama === '' || $password === '') {
    selesai('failed', 'Username, nama, dan password wajib diisi', './create.php');
}
if (!in_array($role, array_keys(ROLE_HOME), true)) {
    selesai('failed', 'Role tidak valid', './create.php');
}

// Username tidak boleh kembar
$cek = mysqli_prepare($connection, "SELECT id FROM user WHERE username = ?");
mysqli_stmt_bind_param($cek, 's', $username);
mysqli_stmt_execute($cek);
if (mysqli_num_rows(mysqli_stmt_get_result($cek)) > 0) {
    selesai('failed', 'Username sudah dipakai', './create.php');
}

$hash = password_hash($password, PASSWORD_DEFAULT);

$stmt = mysqli_prepare($connection, "INSERT INTO user (username, nama, password, role) VALUES (?, ?, ?, ?)");
mysqli_stmt_bind_param($stmt, 'ssss', $username, $nama, $hash, $role);

if (mysqli_stmt_execute($stmt)) {
    selesai('success', 'Berhasil menambah data');
} else {
    selesai('failed', mysqli_stmt_error($stmt), './create.php');
}
