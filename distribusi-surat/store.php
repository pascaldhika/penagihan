<?php
session_start();
require_once '../helper/connection.php';
require '../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\IOFactory;

// Ambil data file
$nama_file = $_FILES['file_excel']['tmp_name'];

// Folder tujuan menyimpan file
$folder = "uploads/";

// Cek folder, buat jika belum ada
if (!is_dir($folder)) {
  mkdir($folder, 0777, true);
}

if (isset($_POST['upload'])) {

    $file_name = $_FILES['file_excel']['name'];
    $file_tmp  = $_FILES['file_excel']['tmp_name'];
    $file_size = $_FILES['file_excel']['size'];

    // Ambil ekstensi file
    $ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

    // Validasi ekstensi
    $allowed_ext = ['xls', 'xlsx'];

    if (!in_array($ext, $allowed_ext)) {
        die("❌ Hanya file Excel (.xls / .xlsx) yang diperbolehkan!");
    }

    // Validasi ukuran file (max 2MB)
    if ($file_size > 2 * 1024 * 1024) {
        die("❌ Ukuran file maksimal 2MB!");
    }    

    // Load file Excel
    try {
        $spreadsheet = IOFactory::load($file_tmp);

        // Upload file Excel
        $nama_file_baru = uniqid() . '.' . $ext;
        $path = $folder . $nama_file_baru;
        move_uploaded_file($file_tmp, $path);
    } catch (Exception $e) {
        die("❌ File tidak valid atau rusak!");
    }

    $sheet = $spreadsheet->getActiveSheet()->toArray();

    foreach ($sheet as $key => $row) {

        // Skip header
        if ($key == 0) continue;

        $tanggal = date('Y-m-d', strtotime($row[0]));
        $nopol = $row[1];
        $alamat = $row[2];
        $kecamatan = $row[3];
        $desa = $row[4];
        $pkb = $row[5];
        $user_id = $row[6];
        $hari = date('Y-m-d', strtotime($row[7]));
        $hasil_dl = $row[8];

        $sql = "INSERT INTO distribusisurat 
                (tanggal, nopol, alamat, kecamatan, desa, pkb, user_id, hari, hasil_dl)
                VALUES 
                ('$tanggal', '$nopol', '$alamat', '$kecamatan', '$desa', '$pkb', '$user_id', '$hari', '$hasil_dl')";

        $connection->query($sql);
    }

    $_SESSION['info'] = [
        'status' => 'success',
        'message' => '✅ Data berhasil diupload!'
    ];
    header('Location: ./index.php');
}