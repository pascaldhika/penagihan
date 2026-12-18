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

// Hanya superadmin yang boleh mengubah data dan menambah foto/video
$is_superadmin = isset($_SESSION['login']['role']) && $_SESSION['login']['role'] == 'superadmin';
if (!$is_superadmin) {
    selesai('failed', 'Hanya superadmin yang dapat mengubah data');
}

// Jika total upload melebihi post_max_size, PHP mengosongkan $_POST dan $_FILES
if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($_POST) && empty($_FILES) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
    selesai('failed', 'Ukuran upload melebihi batas server (post_max_size). Kurangi ukuran file atau hubungi administrator.');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ./index.php');
    exit;
}

$id      = (int) ($_POST['id'] ?? 0);
$judul   = trim($_POST['judul'] ?? '');
$tanggal = trim($_POST['tanggal'] ?? '');
$keterangan = trim($_POST['keterangan'] ?? '');
$kembali = './edit.php?id=' . $id;

// Validasi
$dt = DateTime::createFromFormat('Y-m-d', $tanggal);
if ($judul === '' || mb_strlen($judul) > 255) {
    selesai('failed', 'Kegiatan wajib diisi (maksimal 255 karakter)', $kembali);
}
if (!$dt || $dt->format('Y-m-d') !== $tanggal) {
    selesai('failed', 'Tanggal tidak valid', $kembali);
}

// Catatan (kolom keterangan) boleh kosong
if (mb_strlen($keterangan) > 255) {
    selesai('failed', 'Catatan maksimal 255 karakter', $kembali);
}
if ($keterangan === '') {
    $keterangan = null;
}

// Ambil daftar file lama
$cek = mysqli_prepare($connection, "SELECT foto FROM sosialisasi WHERE id = ?");
mysqli_stmt_bind_param($cek, 'i', $id);
mysqli_stmt_execute($cek);
$lama = mysqli_fetch_assoc(mysqli_stmt_get_result($cek));
if (!$lama) {
    selesai('failed', 'Data tidak ditemukan');
}

// Tambahkan file baru ke daftar lama
$dilewati  = 0;
$list_foto = array_merge(daftar_media($lama['foto']), proses_upload_media('foto', $folder, $dilewati));
$foto_json = json_encode(array_values($list_foto));

$stmt = mysqli_prepare($connection, "UPDATE sosialisasi SET judul = ?, tanggal = ?, keterangan = ?, foto = ? WHERE id = ?");
mysqli_stmt_bind_param($stmt, 'ssssi', $judul, $tanggal, $keterangan, $foto_json, $id);

if (mysqli_stmt_execute($stmt)) {
    $pesan = 'Berhasil mengubah data';
    if ($dilewati > 0) {
        $pesan .= ' (' . pesan_dilewati($dilewati) . ')';
    }
    selesai('success', $pesan);
} else {
    selesai('failed', mysqli_stmt_error($stmt), $kembali);
}
