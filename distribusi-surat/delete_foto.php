<?php
session_start();
require_once '../helper/connection.php';

$id = $_GET['id'];
$nama_file_hapus = $_GET['nama_file'];

// 1. Ambil data JSON lama dari database
$res = mysqli_query($connection, "SELECT foto FROM distribusisurat WHERE id = $id");
$row = mysqli_fetch_assoc($res);
$list_foto = json_decode($row['foto']);

// 2. Cari nama file di dalam array dan hapus
if (($key = array_search($nama_file_hapus, $list_foto)) !== false) {
    unset($list_foto[$key]); // Hapus dari array
}

// 3. Re-index array dan ubah kembali ke JSON
$json_baru = json_encode(array_values($list_foto));

// 4. Update Database
mysqli_query($connection, "UPDATE distribusisurat SET foto = '$json_baru' WHERE id = $id");

// 5. Hapus File Fisik dari Folder
if (file_exists("uploads/" . $nama_file_hapus)) {
    unlink("uploads/" . $nama_file_hapus);
}

$_SESSION['info'] = [
  'status' => 'success',
  'message' => '✅ Foto berhasil dihapus!'
];

// Kembali ke halaman sebelumnya
header("Location: edit.php?id=" . $id);
exit(); // Pastikan script berhenti di sini
?>
