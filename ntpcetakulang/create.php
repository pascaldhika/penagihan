<?php
require_once '../layout/_top.php';
require_once '../helper/connection.php';

// Hanya superadmin yang boleh menambah data
$is_superadmin = isset($_SESSION['login']['role']) && $_SESSION['login']['role'] == 'superadmin';
?>

<style>
    /* Section memenuhi tinggi layar agar tidak ada area putih di bagian bawah */
    .analytics-section {
        min-height: 100vh;
        margin-bottom: 0 !important;
    }

    /* ===== Tampilan HP / layar kecil (desktop tidak terpengaruh) ===== */
    @media (max-width: 768px) {
        .analytics-section {
            padding-left: 12px !important;
            padding-right: 12px !important;
        }
        .analytics-section .metric-value {
            font-size: 18px !important;
        }
        .analytics-section .chart-card {
            padding: 12px !important;
            min-height: 0 !important;
        }
        .analytics-section .card-body {
            padding: 14px !important;
        }

        /* Form: label di atas, kolom isian di bawahnya selebar layar */
        .form-ntp,
        .form-ntp tbody,
        .form-ntp tr,
        .form-ntp td {
            display: block;
            width: 100% !important;
        }
        .form-ntp {
            border-spacing: 0 !important;
        }
        .form-ntp tr {
            margin-bottom: 10px;
        }
        .form-ntp td {
            padding: 3px 0 !important;
        }
        .form-ntp td:empty {
            display: none;
        }
        .form-ntp td:first-child:not([colspan]) {
            font-size: 13px;
            color: rgba(255, 255, 255, 0.75);
        }
        /* Font 16px mencegah iPhone melakukan zoom otomatis saat mengetik */
        .form-ntp .form-control {
            height: 42px;
            font-size: 16px;
        }
        .form-ntp .btn {
            min-height: 40px;
            margin-right: 6px;
        }
    }
</style>

<section class="analytics-section" id="analytics">
    <div class="dashboard-container">
        <br><br>
        <!-- Key Metrics Overview -->
        <div class="metrics-grid">
            <div class="metric-item">
                <div class="metric-value">UPLOAD NTP CETAK ULANG</div>
            </div>
        </div>

        <?php if (!$is_superadmin) : ?>
            <div class="alert alert-danger">Anda tidak memiliki akses untuk menambah data.</div>
            <a href="./index.php" class="btn btn-light">Kembali</a>
        <?php else : ?>

        <!-- Chart Cards -->
        <div class="charts-grid">
            <div class="chart-card">

        <!-- Form upload -->
        <div class="row">
        <div class="col-12">
        <div class="card" data-bs-theme="dark">
            <div class="card-body bg-dark text-white">
                <form action="./store.php" method="POST" enctype="multipart/form-data">
                    <table cellpadding="8" class="w-100 form-ntp">

                    <tr>
                        <td style="width: 200px;">Data</td>
                        <td><input class="form-control" type="file" name="file_excel" accept=".xls,.xlsx" required></td>
                    </tr>
                    <tr>
                        <td></td>
                        <td>
                            <br>
                            <!-- Link download template -->
                            <a href="template_excel_ntpcetakulang.xlsx" download>
                                📥 Download Template Excel
                            </a>
                            <div class="mt-2 text-white-50" style="font-size: 12px;">
                                Urutan kolom: Tanggal, Nopol, Nama, Alamat, Kecamatan, Desa, PKB, Petugas (username/NIP), Ekspedisi (username/NIP).
                                Kolom Petugas harus berisi username terdaftar, dan kolom Ekspedisi harus berisi username user ber-role ekspedisi. Format kedua kolom itu sebagai Teks agar NIP tidak berubah.
                            </div>
                        </td>
                    </tr>

                    <tr>
                        <td></td>
                        <td>
                            <input class="btn btn-primary" type="submit" name="upload" value="Simpan">
                            <a href="./index.php" class="btn btn-light">Kembali</a>
                        </td>
                    </tr>

                    </table>
                </form>
            </div>
        </div>
        </div>
        </div>

            </div>
        </div>

        <?php endif; ?>
    </div>
</section>

<?php
require_once '../layout/_bottom.php';
?>