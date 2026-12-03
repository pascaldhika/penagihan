<?php
require_once '../layout/_top.php';
require_once '../helper/connection.php';

$result = mysqli_query($connection, "SELECT * FROM sosialisasi");
?>

<section class="analytics-section" id="analytics">
    <div class="dashboard-container">
        <br><br>
        <!-- Key Metrics Overview -->
        <div class="metrics-grid">
            <div class="">  
                <div class="metric-value">SOSIALISASI</div>
            </div>
            <div class="">  
            </div>
            <div class="">  
            </div>
            <div class="metric-item">
                <a href="./create.php">
                    <div class="metric-value">TAMBAH DATA</div>
                </a>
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
            <div class="table-responsive  bg-dark">
                <table class="table table-dark table-striped table-hover align-middle" id="table-1">
                <thead>
                    <tr>
                    <th>No</th>
                    <th>Kegiatan</th>
                    <th>Tanggal</th>
                    <th>Foto</th>
                    <th style="width: 150">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $no_urut = 1;
                    while ($data = mysqli_fetch_array($result)) :
                    ?>

                    <tr>
                        <td><?= $no_urut ?></td>
                        <td><?= $data['judul'] ?></td>
                        <td><?= date('d/m/Y', strtotime($data['tanggal'])) ?></td>
                        <td><?= count(json_decode($data['foto'])) ?> foto tersedia</td>
                        <td>
                        <?php if ($_SESSION['login']['role'] == 'admin'){ ?>
                            <a class="btn btn-sm btn-warning" href="edit.php?id=<?= $data['id'] ?>">
                            <i class="fas fa-edit fa-fw"></i>
                            </a>
                            <a class="btn btn-sm btn-danger mb-md-0 mb-1" href="delete.php?id=<?= $data['id'] ?>"
                            onclick="return confirm('Hapus data ini?')">
                            <i class="fas fa-trash fa-fw"></i>
                            </a>
                        <?php } ?>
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
    <br>
    <br>
    <br>
    <br>
    <br>
</section>

<?php
require_once '../layout/_bottom.php';
?>