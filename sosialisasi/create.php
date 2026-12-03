<?php
require_once '../layout/_top.php';
require_once '../helper/connection.php';
?>

<section class="analytics-section" id="analytics">
    <div class="dashboard-container">
        <br><br>
        <!-- Key Metrics Overview -->
        <div class="metrics-grid">
            <div class="metric-item">
                <div class="metric-value">TAMBAH DATA</div>
            </div>
        </div>

        <!-- Chart Cards -->
        <div class="charts-grid">
            <div class="chart-card">
                
            
        <!-- Table sisfo -->
        <div class="row">
        <div class="col-12">
        <div class="card" data-bs-theme="dark">
            <div class="card-body bg-dark text-white">
                <form action="./store.php" method="POST" enctype="multipart/form-data">
                    <table cellpadding="8" class="w-100" style="border-collapse: separate; border-spacing: 0 12px;">

                    <tr>
                        <td>Kegiatan</td>
                        <td><input class="form-control" type="text" name="judul" required></td>
                    </tr>

                    <tr>
                        <td>Tanggal</td>
                        <td><input class="form-control" type="date" name="tanggal" required></td>
                    </tr>
                    
                    <tr>
                        <td>Foto</td>
                        <td><input class="form-control" type="file" name="foto[]" accept="image/*" multiple required></td>
                    </tr>
                    
                    <tr>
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
    <br>
    <br>
    <br>
    <br>
    <br>
</section>

<?php
require_once '../layout/_bottom.php';
?>