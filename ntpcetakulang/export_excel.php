<?php
require_once '../helper/auth.php';
isLogin();
require_once '../helper/connection.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Zona waktu WIB agar "hari ini" sesuai tanggal di Indonesia
date_default_timezone_set('Asia/Jakarta');

// Fungsi escape output
function h($v) {
    return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
}

// Fungsi validasi format tanggal (YYYY-MM-DD)
function valid_date($d) {
    $dt = DateTime::createFromFormat('Y-m-d', $d);
    return $dt && $dt->format('Y-m-d') === $d;
}

// 1. Ambil filter tanggal (sama persis dengan halaman index)
$default_awal  = date('Y-m-d', strtotime('monday this week'));
$default_akhir = date('Y-m-d', strtotime('sunday this week'));

$tanggal_awal  = $_GET['tanggal_awal']  ?? '';
$tanggal_akhir = $_GET['tanggal_akhir'] ?? '';

if (!valid_date($tanggal_awal))  $tanggal_awal  = $default_awal;
if (!valid_date($tanggal_akhir)) $tanggal_akhir = $default_akhir;

if ($tanggal_awal > $tanggal_akhir) {
    [$tanggal_awal, $tanggal_akhir] = [$tanggal_akhir, $tanggal_awal];
}

// 2. Query: hanya data milik user yang sedang login (sama dengan halaman index)
$username_login = $_SESSION['login']['username'] ?? '';

$sql = "SELECT ds.*, u.nama AS nama_petugas, e.nama AS nama_ekspedisi
        FROM ntpcetakulang ds
        JOIN user u ON ds.user_id = u.username
        LEFT JOIN user e ON ds.ekspedisi_id = e.username
        WHERE DATE(ds.tanggal) BETWEEN ? AND ?
          AND ds.user_id = ?
        ORDER BY ds.tanggal DESC";

$stmt = mysqli_prepare($connection, $sql);
mysqli_stmt_bind_param($stmt, 'sss', $tanggal_awal, $tanggal_akhir, $username_login);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

// 3. Header agar browser mengunduh sebagai file Excel
$filename = "Laporan_NTP_Cetak_Ulang_" . date('Ymd_His') . ".xls";
header("Content-type: application/vnd.ms-excel");
header("Content-Disposition: attachment; filename=$filename");
header("Pragma: no-cache");
header("Expires: 0");
?>
<meta charset="UTF-8">
<table border="1">
    <tr>
        <td colspan="14" style="font-weight: bold;">
            NTP Cetak Ulang: <?= date('d/m/Y', strtotime($tanggal_awal)) ?> s/d <?= date('d/m/Y', strtotime($tanggal_akhir)) ?>
        </td>
    </tr>
    <thead>
        <tr style="background-color: #00ccff; font-weight: bold; text-align: center;">
            <th>No</th>
            <th>Tanggal</th>
            <th>Nopol</th>
            <th>Nama</th>
            <th>Alamat</th>
            <th>Kecamatan</th>
            <th>Desa</th>
            <th>PKB</th>
            <th>No HP</th>
            <th>Petugas</th>
            <th>Ekspedisi</th>
            <th>Tanggal DL</th>
            <th>Status</th>
            <th>Durasi</th>
        </tr>
    </thead>
    <tbody>
        <?php
        $no_urut = 1;
        $tgl_now = new DateTime(date('Y-m-d'));

        if (mysqli_num_rows($result) > 0) {
            while ($data = mysqli_fetch_assoc($result)) {
                // Durasi: berapa hari sejak tanggal data sampai hari ini
                $tgl_data = new DateTime(date('Y-m-d', strtotime($data['tanggal'])));
                $umur     = (int) $tgl_data->diff($tgl_now)->format('%r%a');

                if ($umur >= 1 && $umur <= 10) {
                    $durasi = '+' . $umur;
                } elseif ($umur > 10) {
                    $durasi = 'lebih dari 10 hari';
                } else {
                    $durasi = '';
                }

                $tanggal_dl = (!empty($data['tanggal_dl']) && $data['tanggal_dl'] != '0000-00-00')
                    ? date('d/m/Y', strtotime($data['tanggal_dl']))
                    : '';
        ?>
            <tr>
                <td align="center"><?= $no_urut ?></td>
                <td style="vnd.ms-excel.numberformat:@"><?= date('d/m/Y', strtotime($data['tanggal'])) ?></td>
                <td style="vnd.ms-excel.numberformat:@"><?= h(strtoupper($data['nopol'])) ?></td>
                <td><?= h($data['nama']) ?></td>
                <td><?= h($data['alamat']) ?></td>
                <td><?= h($data['kecamatan']) ?></td>
                <td><?= h($data['desa']) ?></td>
                <td align="right"><?= h($data['pkb']) ?></td>
                <td style="vnd.ms-excel.numberformat:@"><?= h($data['no_hp']) ?></td>
                <td><?= h($data['nama_petugas']) ?></td>
                <td><?= h($data['nama_ekspedisi']) ?></td>
                <td style="vnd.ms-excel.numberformat:@"><?= $tanggal_dl ?></td>
                <td><?= h($data['status']) ?></td>
                <td align="center" style="vnd.ms-excel.numberformat:@"><?= $durasi ?></td>
            </tr>
        <?php
                $no_urut++;
            }
        } else {
            echo '<tr><td colspan="14" align="center">Tidak ada data untuk rentang tanggal ini.</td></tr>';
        }
        ?>
    </tbody>
</table>
