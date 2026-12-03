<?php
require_once '../helper/connection.php';

    $id         = $_POST['id'];
    $tanggal    = $_POST['tanggal'];
    $nopol      = $_POST['nopol'];
    $alamat     = $_POST['alamat'];
    $kecamatan  = $_POST['kecamatan'];
    $desa       = $_POST['desa'];
    $pkb        = $_POST['pkb'];
    $user_id    = $_POST['user_id'];
    $hari       = $_POST['hari'];
    $hasil_dl   = $_POST['hasil_dl'];

    $folder = "uploads/";

// 1. Ambil data JSON lama dari database
$query = mysqli_query($connection, "SELECT foto FROM distribusisurat WHERE id = $id");
$data  = mysqli_fetch_assoc($query);

// Pastikan jika kolom kosong, buat array kosong []
$list_foto_lama = json_decode($data['foto'] ?? '[]', true); 
if (!is_array($list_foto_lama)) { $list_foto_lama = []; }

// 2. Proses upload file-file baru
$foto_baru_diupload = [];
$jumlah = count($_FILES['foto']['name']);

for ($i = 0; $i < $jumlah; $i++) {
    $nama_asli = $_FILES['foto']['name'][$i];
    $tmp_name  = $_FILES['foto']['tmp_name'][$i];
    
    $nama_baru = time() . "_" . $i . "_" . $nama_asli;
    
    if (move_uploaded_file($tmp_name, $folder . $nama_baru)) {
        $foto_baru_diupload[] = $nama_baru;
    }
}

// 3. GABUNGKAN array lama dengan array baru (Merge)
$list_foto_final = array_merge($list_foto_lama, $foto_baru_diupload);

// 4. Update kembali ke database dalam format JSON
$json_baru = json_encode(array_values($list_foto_final));

$query = mysqli_query($connection, "UPDATE distribusisurat SET tanggal = '$tanggal', nopol = '$nopol', alamat = '$alamat', kecamatan = '$kecamatan'
, desa = '$desa', pkb = '$pkb', user_id = '$user_id', hari = '$hari', hasil_dl = '$hasil_dl', foto = '$json_baru' WHERE id = '$id'");

if ($query) {
  $_SESSION['info'] = [
    'status' => 'success',
    'message' => 'Berhasil mengubah data'
  ];
  header('Location: ./index.php');
} else {
  $_SESSION['info'] = [
    'status' => 'failed',
    'message' => mysqli_error($connection)
  ];
  header('Location: ./index.php');
}