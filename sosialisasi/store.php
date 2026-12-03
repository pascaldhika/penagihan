<?php
session_start();
require_once '../helper/connection.php';

$judul = $_POST['judul'];
$tanggal = $_POST['tanggal'];

// Folder tujuan menyimpan file
$folder = "uploads/";

// Cek folder, buat jika belum ada
if (!is_dir($folder)) {
  mkdir($folder, 0777, true);
}

if (isset($_FILES['foto'])) {
    $semua_nama_foto = []; // Array penampung nama file

    $jumlah_file = count($_FILES['foto']['name']);

    for ($i = 0; $i < $jumlah_file; $i++) {
        $tmp_name = $_FILES['foto']['tmp_name'][$i];
        $nama_asli = $_FILES['foto']['name'][$i];
        
        // Buat nama unik agar tidak bentrok
        $nama_baru = time() . "_" . $i . "_" . $nama_asli;
        $path = $folder . $nama_baru;

        if (move_uploaded_file($tmp_name, $path)) {
            $semua_nama_foto[] = $nama_baru; // Masukkan ke array
        }
    }

    // Ubah array nama file menjadi format JSON (teks)
    $foto_json = json_encode($semua_nama_foto);

    // Simpan ke 1 kolom di database
    $query = "INSERT INTO sosialisasi (judul, tanggal, foto) VALUES ('$judul', '$tanggal', '$foto_json')";
    mysqli_query($connection, $query);

    $_SESSION['info'] = [
        'status' => 'success',
        'message' => '✅ Data berhasil diupload!'
    ];
    header('Location: ./index.php');
}