<?php
require_once '../helper/auth.php';
isLogin();
require_once '../helper/connection.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'media_helper.php';

$folder = 'uploads/';
$ajax   = (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest');

// Selesai: untuk upload lewat AJAX (dengan progress bar) balas JSON, selain itu redirect biasa
function selesai($status, $pesan, $tujuan = './index.php') {
    global $ajax;
    if ($ajax) {
        header('Content-Type: application/json; charset=utf-8');
        if ($status === 'success') {
            $_SESSION['info'] = ['status' => $status, 'message' => $pesan];
        }
        echo json_encode(['ok' => $status === 'success', 'message' => $pesan, 'redirect' => $tujuan]);
        exit;
    }
    $_SESSION['info'] = ['status' => $status, 'message' => $pesan];
    header('Location: ' . $tujuan);
    exit;
}

// Hanya superadmin yang boleh menambah data
$is_superadmin = isset($_SESSION['login']['role']) && $_SESSION['login']['role'] == 'superadmin';
if (!$is_superadmin) {
    selesai('failed', 'Anda tidak memiliki akses untuk menambah data');
}

// Jika total upload melebihi post_max_size, PHP mengosongkan $_POST dan $_FILES
if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($_POST) && empty($_FILES) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
    selesai('failed', 'Ukuran upload melebihi batas server (post_max_size). Kurangi ukuran file atau hubungi administrator.', './create.php');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ./create.php');
    exit;
}

$judul   = trim($_POST['judul'] ?? '');
$tanggal = trim($_POST['tanggal'] ?? '');

// Validasi
$dt = DateTime::createFromFormat('Y-m-d', $tanggal);
if ($judul === '' || mb_strlen($judul) > 255) {
    selesai('failed', 'Kegiatan wajib diisi (maksimal 255 karakter)', './create.php');
}
if (!$dt || $dt->format('Y-m-d') !== $tanggal) {
    selesai('failed', 'Tanggal tidak valid', './create.php');
}

// Upload foto dan video
$dilewati = 0;
$media    = proses_upload_media('foto', $folder, $dilewati);

if (count($media) === 0) {
    selesai('failed', 'Tidak ada file yang valid. ' . pesan_dilewati($dilewati), './create.php');
}

$foto_json = json_encode($media);

$stmt = mysqli_prepare($connection, "INSERT INTO sosialisasi (judul, tanggal, foto) VALUES (?, ?, ?)");
mysqli_stmt_bind_param($stmt, 'sss', $judul, $tanggal, $foto_json);

if (mysqli_stmt_execute($stmt)) {
    $pesan = '✅ Data berhasil diupload!';
    if ($dilewati > 0) {
        $pesan .= ' (' . pesan_dilewati($dilewati) . ')';
    }
    selesai('success', $pesan);
} else {
    selesai('failed', mysqli_stmt_error($stmt), './create.php');
}
