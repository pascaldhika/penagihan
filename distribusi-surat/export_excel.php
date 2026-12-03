<?php
require_once '../helper/connection.php';

// 1. Ambil nilai filter dari URL kiriman tombol download
$filter_bulan = isset($_GET['bulan']) ? $_GET['bulan'] : '';
$filter_tahun = isset($_GET['tahun']) ? $_GET['tahun'] : '';

// 2. Terapkan query filter yang sama persis dengan halaman utama
$query = "SELECT ds.*, u.nama FROM distribusisurat ds JOIN user u ON ds.user_id = u.username";
$conditions = [];
if ($filter_bulan != '') {
    $conditions[] = "MONTH(ds.tanggal) = '$filter_bulan'";
}
if ($filter_tahun != '') {
    $conditions[] = "YEAR(ds.tanggal) = '$filter_tahun'";
}
if (count($conditions) > 0) {
    $query .= " WHERE " . implode(' AND ', $conditions);
}
$query .= " ORDER BY ds.tanggal DESC";
$result = mysqli_query($connection, $query);

// 3. Set Header agar browser membaca output sebagai file unduhan Excel
$filename = "Laporan_Distribusi_Surat_" . date('Ymd_His') . ".xls";
header("Content-type: application/vnd-ms-excel");
header("Content-Disposition: attachment; filename=$filename");
header("Pragma: no-cache");
header("Expires: 0");
?>

<table border="1">
    <thead>
        <tr style="background-color: #00ccff; font-weight: bold; text-align: center;">
            <th>No</th>
            <th>Tanggal</th>
            <th>Nopol</th>
            <th>Alamat</th>
            <th>Kecamatan</th>
            <th>Desa</th>
            <th>PKB</th>
            <th>Petugas</th>
            <th>Hari H</th>
            <th>Durasi Selisih</th>
            <th>Hasil DL</th>
        </tr>
    </thead>
    <tbody>
        <?php
        $no_urut = 1;
        if (mysqli_num_rows($result) > 0) {
            while ($data = mysqli_fetch_array($result)) {
                $tanggal1 = new DateTime($data['tanggal']);
                $tanggal2 = new DateTime($data['hari']);
                $selisih = $tanggal1->diff($tanggal2);
        ?>
            <tr>
                <td align="center"><?= $no_urut ?></td>
                <td style="vnd.ms-excel.numberformat:@"><?= date('d/m/Y', strtotime($data['tanggal'])) ?></td>
                <td style="vnd.ms-excel.numberformat:@"><?= strtoupper($data['nopol']) ?></td>
                <td><?= $data['alamat'] ?></td>
                <td><?= $data['kecamatan'] ?></td>
                <td><?= $data['desa'] ?></td>
                <td align="right"><?= $data['pkb'] ?></td>
                <td><?= $data['nama'] ?></td>
                <td style="vnd.ms-excel.numberformat:@"><?= date('d/m/Y', strtotime($data['hari'])) ?></td>
                <td align="center"><?= $selisih->days ?> Hari</td>
                <td><?= $data['hasil_dl'] ?></td>
            </tr>
        <?php
                $no_urut++;
            }
        } else {
            echo '<tr><td colspan="11" align="center">Tidak ada data untuk filter ini.</td></tr>';
        }
        ?>
    </tbody>
</table>