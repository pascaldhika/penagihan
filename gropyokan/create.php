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
                <div class="metric-value">UPLOAD GROPYOKAN SURAT</div>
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
                    <table cellpadding="8" class="w-100">

                    <tr>
                        <td>Data</td>
                        <td><input class="form-control" type="file" name="file_excel" accept=".xls,.xlsx" required></td>
                    </tr>

                    <tr>
                        <td></td>
                        <td><br>
                            <!-- Link download template -->
                            <a href="template_excel_gropyokan.xlsx" download>
                                📥 Download Template Excel
                            </a>
                        </td>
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
    <br>
    <br>
    <br>
    <br>
    <br>
    <br>
    <br>
    <br>
    <br>
</section>

<?php
require_once '../layout/_bottom.php';
?>