<?php
require_once '../helper/auth.php';
isLogin();
require_once '../helper/connection.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$is_superadmin  = isset($_SESSION['login']['role']) && $_SESSION['login']['role'] == 'superadmin';
$username_login = $_SESSION['login']['username'] ?? '';

// Folder foto
$folder = 'uploads/';

function selesai($status, $pesan, $tujuan = './index.php') {
    $_SESSION['info'] = ['status' => $status, 'message' => $pesan];
    header('Location: ' . $tujuan);
    exit;
}

function tanggal_valid($t) {
    $dt = DateTime::createFromFormat('Y-m-d', $t);
    return $dt && $dt->format('Y-m-d') === $t;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ./index.php');
    exit;
}

$id       = (int) ($_POST['id'] ?? 0);
$hari     = trim($_POST['hari'] ?? '');
$hasil_dl = trim($_POST['hasil_dl'] ?? '');

// Ambil data yang akan diubah; petugas biasa hanya boleh data miliknya sendiri
$sql_cek = "SELECT id, foto FROM distribusisurat WHERE id = ?" . ($is_superadmin ? "" : " AND user_id = ?");
$cek     = mysqli_prepare($connection, $sql_cek);
if ($is_superadmin) {
    mysqli_stmt_bind_param($cek, 'i', $id);
} else {
    mysqli_stmt_bind_param($cek, 'is', $id, $username_login);
}
mysqli_stmt_execute($cek);
$lama = mysqli_fetch_assoc(mysqli_stmt_get_result($cek));

if (!$lama) {
    selesai('failed', 'Data tidak ditemukan atau Anda tidak berhak mengubahnya');
}

// Hari Pengembalian boleh kosong; jika diisi harus tanggal yang valid
if ($hari === '') {
    $hari = null;
} elseif (!tanggal_valid($hari)) {
    selesai('failed', 'Hari pengembalian tidak valid', './edit.php?id=' . $id);
}

// ---------- Kolom data upload: hanya superadmin ----------
if ($is_superadmin) {
    $tanggal   = trim($_POST['tanggal'] ?? '');
    $nopol     = strtoupper(trim($_POST['nopol'] ?? ''));
    $nama      = trim($_POST['nama'] ?? '');
    $alamat    = trim($_POST['alamat'] ?? '');
    $kecamatan = trim($_POST['kecamatan'] ?? '');
    $desa      = trim($_POST['desa'] ?? '');
    $pkb       = str_replace(',', '.', trim($_POST['pkb'] ?? '0'));
    $user_id   = trim($_POST['user_id'] ?? '');

    if (!tanggal_valid($tanggal)) {
        selesai('failed', 'Tanggal tidak valid', './edit.php?id=' . $id);
    }
    if ($nopol === '') {
        selesai('failed', 'Nopol wajib diisi', './edit.php?id=' . $id);
    }
    if (!is_numeric($pkb)) {
        selesai('failed', 'PKB harus berupa angka', './edit.php?id=' . $id);
    }

    // Petugas harus username yang terdaftar (berelasi ke tabel user)
    $cek_user = mysqli_prepare($connection, "SELECT username FROM user WHERE username = ?");
    mysqli_stmt_bind_param($cek_user, 's', $user_id);
    mysqli_stmt_execute($cek_user);
    if (mysqli_num_rows(mysqli_stmt_get_result($cek_user)) === 0) {
        selesai('failed', 'Petugas tidak terdaftar', './edit.php?id=' . $id);
    }
}

// ---------- Upload foto baru (semua petugas) ----------
$list_foto = json_decode((string) $lama['foto'], true);
if (!is_array($list_foto)) {
    $list_foto = trim((string) $lama['foto']) !== '' ? [basename($lama['foto'])] : [];
}

$diizinkan = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
$dilewati  = 0;

if (isset($_FILES['foto']) && is_array($_FILES['foto']['name'])) {
    if (!is_dir($folder)) {
        mkdir($folder, 0755, true);
    }
    $jumlah = count($_FILES['foto']['name']);
    for ($i = 0; $i < $jumlah; $i++) {
        if ($_FILES['foto']['error'][$i] === UPLOAD_ERR_NO_FILE) {
            continue; // tidak ada file dipilih
        }
        $tmp = $_FILES['foto']['tmp_name'][$i];
        $ext = strtolower(pathinfo($_FILES['foto']['name'][$i], PATHINFO_EXTENSION));

        // Harus gambar sungguhan, ekstensi diizinkan, ukuran maksimal 5MB
        if ($_FILES['foto']['error'][$i] !== UPLOAD_ERR_OK
            || !in_array($ext, $diizinkan, true)
            || $_FILES['foto']['size'][$i] > 5 * 1024 * 1024
            || @getimagesize($tmp) === false) {
            $dilewati++;
            continue;
        }

        $nama_baru = time() . '_' . $i . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
        if (move_uploaded_file($tmp, $folder . $nama_baru)) {
            $list_foto[] = $nama_baru;
        } else {
            $dilewati++;
        }
    }
}
$json_foto = json_encode(array_values($list_foto));

// ---------- Simpan ----------
if ($is_superadmin) {
    $sql  = "UPDATE distribusisurat
             SET tanggal = ?, nopol = ?, nama = ?, alamat = ?, kecamatan = ?, desa = ?, pkb = ?, user_id = ?,
                 hari = ?, hasil_dl = ?, foto = ?
             WHERE id = ?";
    $stmt = mysqli_prepare($connection, $sql);
    mysqli_stmt_bind_param($stmt, 'sssssssssssi', $tanggal, $nopol, $nama, $alamat, $kecamatan, $desa, $pkb, $user_id, $hari, $hasil_dl, $json_foto, $id);
} else {
    // Petugas biasa hanya mengubah Hari Pengembalian dan foto (Hasil DL hanya superadmin)
    $sql  = "UPDATE distribusisurat SET hari = ?, foto = ? WHERE id = ? AND user_id = ?";
    $stmt = mysqli_prepare($connection, $sql);
    mysqli_stmt_bind_param($stmt, 'ssis', $hari, $json_foto, $id, $username_login);
}

if (mysqli_stmt_execute($stmt)) {
    $pesan = 'Berhasil mengubah data';
    if ($dilewati > 0) {
        $pesan .= " ($dilewati foto dilewati: harus gambar jpg/png/gif/webp maksimal 5MB)";
    }
    selesai('success', $pesan);
} else {
    selesai('failed', mysqli_stmt_error($stmt));
}
