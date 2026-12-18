<?php

require_once '../layout/_top.php';
require_once '../helper/connection.php';

// Zona waktu WIB agar "hari ini" sesuai tanggal di Indonesia
date_default_timezone_set('Asia/Jakarta');

// Penanda apakah user yang login adalah superadmin
$is_superadmin = isset($_SESSION['login']['role']) && $_SESSION['login']['role'] == 'superadmin';

// Fungsi escape output agar aman dari XSS
function h($v) {
    return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
}

// Fungsi validasi format tanggal (YYYY-MM-DD)
function valid_date($d) {
    $dt = DateTime::createFromFormat('Y-m-d', $d);
    return $dt && $dt->format('Y-m-d') === $d;
}

// 1. Default: minggu berjalan (Senin - Minggu)
$default_awal  = date('Y-m-d', strtotime('monday this week'));
$default_akhir = date('Y-m-d', strtotime('sunday this week'));

// 2. Ambil filter dari URL, jika kosong/tidak valid pakai default
$tanggal_awal  = $_GET['tanggal_awal']  ?? '';
$tanggal_akhir = $_GET['tanggal_akhir'] ?? '';

if (!valid_date($tanggal_awal))  $tanggal_awal  = $default_awal;
if (!valid_date($tanggal_akhir)) $tanggal_akhir = $default_akhir;

// Jika tanggal awal > tanggal akhir, tukar otomatis
if ($tanggal_awal > $tanggal_akhir) {
    [$tanggal_awal, $tanggal_akhir] = [$tanggal_akhir, $tanggal_awal];
}

// Username user yang sedang login (dipakai untuk membatasi data per petugas)
$username_login = $_SESSION['login']['username'] ?? '';

// 3. Query dengan prepared statement (aman dari SQL injection)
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

// Penanda apakah filter sedang berbeda dari default (untuk tombol Reset)
$is_filtered = ($tanggal_awal !== $default_awal || $tanggal_akhir !== $default_akhir);
?>
<style>
    /* Mengunci agar section membentang minimal setinggi layar browser */
    .analytics-section {
        min-height: 100vh;
        display: flex;
        flex-direction: column;
        justify-content: flex-start;
        background-color: #0f111a; /* Samakan dengan warna background dark project Anda jika berbeda */
        margin-bottom: 0 !important;
        padding-bottom: 50px;
    }
    .dashboard-container {
        flex: 1;
        width: 100%;
    }
    /* Memperbaiki tampilan tombol filter agar sejajar rapi */
    .filter-wrapper form {
        flex-wrap: wrap;
    }

    /* Tinggi select "Show entries" disamakan dengan kolom Search */
    .dataTables_wrapper .dataTables_length select,
    .dataTables_wrapper .dataTables_filter input {
        height: 32px !important;
        min-height: 32px !important;
        padding-top: 4px !important;
        padding-bottom: 4px !important;
        font-size: 13px !important;
        line-height: 1.2 !important;
    }

    /* Header tabel lebih besar dan jelas */
    #table-1 thead th {
        font-size: 14px !important;
        font-weight: 700 !important;
        color: #e6ecff !important;
        letter-spacing: 0.2px;
        white-space: nowrap;
        vertical-align: middle;
    }

    /* Nopol selalu satu baris */
    #table-1 td[data-label="Nopol"] {
        white-space: nowrap;
    }

    /* ===== Layar laptop/desktop: area konten dilebarkan agar kolom tabel muat ===== */
    @media (min-width: 769px) {
        .analytics-section {
            padding-left: 24px;
            padding-right: 24px;
        }
        .dashboard-container {
            max-width: 1800px;
        }
        /* Judul di kiri, tombol Tambah Data di kanan dengan lebar tetap */
        .analytics-section .metrics-grid {
            display: flex !important;
            justify-content: space-between;
            align-items: center;
            gap: 20px;
        }
        .analytics-section .metrics-grid .metric-content {
            flex: 1 1 auto;
        }
        .analytics-section .metrics-grid .metric-item {
            flex: 0 0 auto;
            width: 220px;
        }
        #table-1 thead th {
            padding: 10px 22px 10px 8px !important;
        }
        #table-1 tbody td {
            padding: 8px !important;
            font-size: 13px;
        }
    }

    /* ===== Tampilan HP / layar kecil (desktop tidak terpengaruh) ===== */
    @media (max-width: 768px) {
        /* Saat kolom difokuskan, browser tidak menggulir ke balik navbar yang fixed */
        html {
            scroll-padding-top: 130px;
        }
        .analytics-section {
            padding-bottom: 30px;
        }
        /* Beri jarak agar judul tidak tertutup navbar */
        .dashboard-container {
            padding-top: 45px;
        }

        /* Judul dan 2 tombol menu: tersusun ke bawah */
        .analytics-section .metrics-grid {
            grid-template-columns: 1fr !important;
            gap: 10px !important;
        }
        .analytics-section .metric-content {
            grid-column: span 1 !important;
        }
        .analytics-section h2 {
            font-size: 1.5rem;
        }
        .analytics-section .metric-item {
            padding: 12px !important;
            text-align: center;
        }
        .analytics-section .metric-item .metric-value {
            font-size: 14px !important;
        }

        /* Card lebih rapat */
        .analytics-section .card {
            border-radius: 14px !important;
        }
        .analytics-section .card-body {
            padding: 12px !important;
        }

        /* Filter tanggal: Dari / s/d masing-masing satu baris, tombol sebaris */
        .filter-wrapper form {
            gap: 8px !important;
        }
        .filter-wrapper form label {
            flex: 0 0 96px;
            margin: 0 !important;
        }
        .filter-wrapper form input[type="date"] {
            flex: 1 1 calc(100% - 112px);
            width: auto !important;
            min-width: 0;
        }
        .filter-wrapper form .btn {
            flex: 1 1 auto;
            justify-content: center;
            margin-left: 0 !important;
        }
        /* Pastikan filter berada di atas lapisan lain & mudah disentuh di HP */
        .filter-wrapper {
            position: relative;
            z-index: 5;
        }
        .filter-wrapper form input[type="date"] {
            height: 40px !important;
            font-size: 16px !important;
            pointer-events: auto;
            touch-action: manipulation;
        }
        .filter-wrapper form .btn {
            height: 40px !important;
            pointer-events: auto;
        }

        /* Show entries & Search rapi dan rata kiri */
        .dataTables_length, .dataTables_filter, .dataTables_info, .dataTables_paginate,
        .dt-length, .dt-search, .dt-info, .dt-paging {
            float: none !important;
            text-align: left !important;
            margin-bottom: 8px;
        }
        /* Hilangkan margin/padding grid Bootstrap pada baris Show & Search agar keduanya mulai dari garis kiri yang sama */
        .dataTables_wrapper .row {
            margin-left: 0 !important;
            margin-right: 0 !important;
        }
        .dataTables_wrapper .row > [class*="col-"] {
            flex: 0 0 100%;
            max-width: 100%;
            padding-left: 0 !important;
            padding-right: 0 !important;
        }
        .dataTables_wrapper .dataTables_filter,
        .dataTables_wrapper .dataTables_length,
        .dt-container .dt-search,
        .dt-container .dt-length {
            padding-left: 0 !important;
            padding-right: 0 !important;
            margin-left: 0 !important;
            margin-right: 0 !important;
        }
        .dataTables_wrapper .dataTables_filter label,
        .dt-container .dt-search label {
            display: flex;
            align-items: center;
            justify-content: flex-start;
            gap: 8px;
            margin: 0 !important;
            padding: 0 !important;
            width: 100%;
            text-align: left !important;
            text-indent: 0 !important;
        }
        .dataTables_filter input, .dt-search input {
            flex: 1;
            width: auto !important;
            margin: 0 !important;
            min-width: 0;
        }
        .dataTables_paginate, .dt-paging {
            overflow-x: auto;
        }

        /* Tabel diubah jadi kartu per data (tidak perlu geser ke samping) */
        .analytics-section .table-responsive,
        .analytics-section .dataTables_wrapper,
        .analytics-section .dt-container {
            width: 100% !important;
            max-width: 100% !important;
            overflow-x: hidden !important;
        }
        #table-1, #table-1 tbody {
            display: block !important;
            width: 100% !important;
            max-width: 100% !important;
            min-width: 0 !important;
        }
        #table-1 thead {
            display: none !important;
        }
        #table-1 tbody tr {
            display: block !important;
            box-sizing: border-box;
            width: 100% !important;
            max-width: 100% !important;
            margin-bottom: 12px;
            padding: 6px 12px;
            border: 1px solid rgba(255, 255, 255, 0.12);
            border-radius: 12px;
            background: rgba(255, 255, 255, 0.04) !important;
            overflow: hidden;
        }
        #table-1 tbody td {
            display: grid !important;
            grid-template-columns: 38% minmax(0, 1fr);
            align-items: center;
            column-gap: 12px;
            min-width: 0;
            width: auto !important;
            padding: 7px 0 !important;
            border: 0 !important;
            border-bottom: 1px solid rgba(255, 255, 255, 0.06) !important;
            background: transparent !important;
            box-shadow: none !important;
            text-align: left !important;
            font-size: 13px;
            white-space: normal !important;
            overflow-wrap: anywhere;
        }
        #table-1 tbody td:last-child {
            border-bottom: 0 !important;
        }
        #table-1 tbody td .badge {
            justify-self: start;
        }
        #table-1 tbody td::before {
            content: attr(data-label);
            text-align: left;
            font-weight: 600;
            font-size: 12px;
            color: rgba(255, 255, 255, 0.55);
        }
        /* Kolom Aksi: tombol di tengah, sembunyikan jika kosong */
        #table-1 tbody td.aksi-cell {
            display: flex !important;
            justify-content: center;
        }
        #table-1 tbody td.aksi-cell::before {
            content: none;
        }
        #table-1 tbody td.aksi-cell:not(:has(.btn-group)) {
            display: none !important;
        }
        /* Pesan "No data available" */
        #table-1 tbody td.dataTables_empty {
            display: block !important;
            text-align: center !important;
        }
        #table-1 tbody td.dataTables_empty::before {
            content: none;
        }
    }
</style>
<section class="analytics-section" id="analytics">
    <div class="dashboard-container">
        <br><br>
        
        <div class="metrics-grid" style="align-items: center; margin-bottom: 20px;">
            <div class="metric-content" style="grid-column: span 2;">  
                <h2 style="background: linear-gradient(135deg, #ffffff 0%, #00ffcc 100%); -webkit-background-clip: text; -webkit-text-fill-color: transparent; font-weight: 700; margin: 0;">
                    NTP Cetak Ulang
                </h2>
            </div>
            
            <?php if ($is_superadmin) : ?>
            <div class="metric-item" style="padding: 15px; margin: 0;">
                <a href="./create.php" style="text-decoration: none;">
                    <div class="metric-value" style="font-size: 18px; color: #00ffcc;">
                        <i class="fas fa-plus-circle fa-fw"></i> TAMBAH DATA
                    </div>
                </a>
            </div>
            <?php endif; ?>
        </div>

        <div class="row">
            <div class="col-12">
                <div class="card" data-bs-theme="dark" style="background: rgba(255, 255, 255, 0.03); border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 20px; overflow: hidden;">
                    <div class="card-body p-4 bg-dark text-white">
                        
                        <div class="filter-wrapper mb-3 pb-3" style="border-bottom: 1px solid rgba(255, 254, 254, 0.05);">
                            <form method="GET" action="" class="d-flex align-items-center gap-2 m-0">

                                <label class="filter-label text-white mb-0" style="font-size: 13px; white-space: nowrap; flex-shrink: 0; margin-right: 8px;">Tanggal Awal</label>
                                <input type="date" name="tanggal_awal" value="<?= htmlspecialchars($tanggal_awal) ?>"
                                       class="form-control form-control-sm text-black border-secondary"
                                       style="background: #fff; width: 150px; font-size: 12px; height: 32px;">

                                <label class="filter-label text-white mb-0" style="font-size: 13px; white-space: nowrap; flex-shrink: 0; margin: 0 8px 0 18px;">Tanggal Akhir</label>
                                <input type="date" name="tanggal_akhir" value="<?= htmlspecialchars($tanggal_akhir) ?>"
                                       class="form-control form-control-sm text-black border-secondary"
                                       style="background: #fff; width: 150px; font-size: 12px; height: 32px;">

                                <button type="submit" class="btn btn-sm btn-info fw-bold text-dark d-flex align-items-center gap-1" style="background: #00ccff; border: none; padding: 4px 14px; font-size: 12px; height: 32px; margin-left: 14px;">
                                    <i class="fas fa-search"></i> Tampilkan
                                </button>

                                <a href="export_excel.php?tanggal_awal=<?= urlencode($tanggal_awal) ?>&tanggal_akhir=<?= urlencode($tanggal_akhir) ?>" class="btn btn-sm btn-success fw-bold text-white d-flex align-items-center gap-1" style="padding: 4px 14px; font-size: 12px; height: 32px; margin-left: 8px;">
                                    <i class="fas fa-file-excel"></i> Download Excel
                                </a>

                                <?php if ($is_filtered) : ?>
                                    <a href="index.php" class="btn btn-sm btn-outline-secondary d-flex align-items-center" style="padding: 4px 10px; font-size: 12px; height: 32px; margin-left: 8px;">
                                        <i class="fas fa-sync-alt"></i> Reset
                                    </a>
                                <?php endif; ?>
                            </form>
                        </div>

                        <div class="table-responsive bg-dark">
                            <table class="table table-dark table-striped table-hover align-middle" id="table-1">
                                <thead>
                                    <tr>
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
                                        <th style="width: 120px; text-align: center;">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    $no_urut = 1;
                                    while ($data = mysqli_fetch_array($result)) :
                                            // Durasi: berapa hari sejak tanggal data (kolom Tanggal) sampai hari ini
                                            $tgl_data = new DateTime(date('Y-m-d', strtotime($data['tanggal'])));
                                            $tgl_now  = new DateTime(date('Y-m-d'));
                                            $umur     = (int) $tgl_data->diff($tgl_now)->format('%r%a');
                                    ?>
                                    <tr>
                                        <td data-label="No"><?= $no_urut ?></td>
                                        <td data-label="Tanggal"><?= date('d/m/Y', strtotime($data['tanggal'])) ?></td>
                                        <td data-label="Nopol"><?= h($data['nopol']) ?></td>
                                        <td data-label="Nama"><?= h($data['nama']) ?></td>
                                        <td data-label="Alamat"><?= h($data['alamat']) ?></td>
                                        <td data-label="Kecamatan"><?= h($data['kecamatan']) ?></td>
                                        <td data-label="Desa"><?= h($data['desa']) ?></td>
                                        <td data-label="PKB" align="right" class="fw-bold text-info"><?= number_format((float) $data['pkb'], 0, ',', '.') ?></td>
                                        <td data-label="No HP"><?= h($data['no_hp']) ?></td>
                                        <td data-label="Petugas"><?= h($data['nama_petugas']) ?></td>
                                        <td data-label="Ekspedisi"><?= h($data['nama_ekspedisi']) ?></td>
                                        <td data-label="Tanggal DL"><?= (!empty($data['tanggal_dl']) && $data['tanggal_dl'] != '0000-00-00') ? date('d/m/Y', strtotime($data['tanggal_dl'])) : '' ?></td>
                                        <td data-label="Status">
                                            <?php if (!empty($data['status'])) : ?>
                                                <span class="badge bg-secondary"><?= h($data['status']) ?></span>
                                            <?php endif; ?>
                                        </td>
                                        <td data-label="Durasi">
                                            <?php if ($umur >= 1 && $umur <= 10) : ?>
                                                <span class="badge <?= $umur > 7 ? 'bg-danger' : 'bg-success' ?>">+<?= $umur ?></span>
                                            <?php elseif ($umur > 10) : ?>
                                                <span class="badge bg-danger">lebih dari 10 hari</span>
                                            <?php endif; ?>
                                        </td>
                                        <td align="center" class="aksi-cell">
                                            <div class="btn-group" role="group">
                                                <a class="btn btn-sm btn-warning" href="edit.php?id=<?= (int) $data['id'] ?>" title="Edit Data">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <?php if ($is_superadmin) : ?>
                                                <a class="btn btn-sm btn-danger mb-md-0 mb-1" href="delete.php?id=<?= (int) $data['id'] ?>" 
                                                   onclick="return confirm('Hapus data nopol <?= h(addslashes($data['nopol'])) ?>?')" title="Hapus Data">
                                                    <i class="fas fa-trash"></i>
                                                </a>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php
                                        $no_urut++;
                                    endwhile;
                                    ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
    </div>
</section>

<script>
// Bahasa Indonesia untuk DataTables (tabel dibuat ulang dengan teks Indonesia setelah semua script halaman dimuat)
window.addEventListener('load', function () {
    if (!window.jQuery || !jQuery.fn.DataTable) return;
    var $tbl = jQuery('#table-1');
    if (jQuery.fn.DataTable.isDataTable($tbl)) {
        $tbl.DataTable().destroy();
    }
    $tbl.DataTable({
        language: {
            lengthMenu: 'Tampilkan _MENU_ entri',
            search: 'Cari:',
            info: 'Tampilkan _START_ sampai _END_ dari _TOTAL_ entri',
            infoEmpty: 'Tampilkan 0 sampai 0 dari 0 entri',
            infoFiltered: '(disaring dari _MAX_ total entri)',
            zeroRecords: 'Tidak ada data yang cocok',
            emptyTable: <?= json_encode('Tidak ada data pada rentang tanggal ' . date('d/m/Y', strtotime($tanggal_awal)) . ' s/d ' . date('d/m/Y', strtotime($tanggal_akhir)) . '.') ?>,
            paginate: {
                first: 'Pertama',
                previous: 'Sebelumnya',
                next: 'Selanjutnya',
                last: 'Terakhir'
            }
        }
    });
});

// Buka kalender saat kolom tanggal disentuh/diklik (cadangan untuk browser yang tidak otomatis membukanya)
document.querySelectorAll('.filter-wrapper input[type="date"]').forEach(function (el) {
    el.addEventListener('click', function () {
        if (typeof el.showPicker === 'function') {
            try { el.showPicker(); } catch (e) {}
        }
    });
});
</script>

<?php
require_once '../layout/_bottom.php';
?>
