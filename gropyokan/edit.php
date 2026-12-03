<?php
require_once '../layout/_top.php';
require_once '../helper/connection.php';

$id = $_GET['id'];
$query = mysqli_query($connection, "SELECT * FROM gropyokan WHERE id='$id'");
?>

<section class="analytics-section" id="analytics">
    <div class="dashboard-container">
        <br><br>
        <!-- Key Metrics Overview -->
        <div class="metrics-grid">
            <div class="metric-item">
                <div class="metric-value">EDIT GROPYOKAN SURAT</div>
            </div>
        </div>

        <div class="charts-grid">
            <div class="chart-card">
                
            
        <div class="row">
        <div class="col-12">
        <div class="card" data-bs-theme="dark">
            <div class="card-body bg-dark text-white">
                <form action="./update.php" method="POST" enctype="multipart/form-data">
                <?php
                while ($row = mysqli_fetch_array($query)) {
                    
                    // Mengubah kembali teks JSON dari database menjadi array PHP (Gaya OPGAB)
                    $list_foto = json_decode($row['foto']);
                ?>
                    <input type="hidden" name="id" value="<?= $row['id'] ?>">
                    <table cellpadding="8" class="w-100" style="border-collapse: separate; border-spacing: 0 12px;">

                    <tr>
                        <td style="width: 200px;">Tanggal</td>
                        <td><input class="form-control" type="date" name="tanggal" required value="<?= $row['tanggal'] ?>"></td>
                    </tr>
                    
                    <tr>
                        <td>Nopol</td>
                        <td><input class="form-control" type="text" name="nopol" required value="<?= $row['nopol'] ?>"></td>
                    </tr>
                    
                    <tr>
                        <td>Alamat</td>
                        <td><input class="form-control" type="text" name="alamat" required value="<?= $row['alamat'] ?>"></td>
                    </tr>
                    
                    <tr>
                        <td>Kecamatan</td>
                        <td><input class="form-control" type="text" name="kecamatan" required value="<?= $row['kecamatan'] ?>"></td>
                    </tr>
                    
                    <tr>
                        <td>Desa</td>
                        <td><input class="form-control" type="text" name="desa" required value="<?= $row['desa'] ?>"></td>
                    </tr>
                    
                    <tr>
                        <td>PKB</td>
                        <td><input class="form-control" type="number" name="pkb" required value="<?= (int)$row['pkb'] ?>"></td>
                    </tr>
                    
                    <tr>
                        <td>Petugas</td>
                        <td><input class="form-control" type="text" name="user_id" required value="<?= $row['user_id'] ?>"></td>
                    </tr>
                    
                    <tr>
                        <td>Hari</td>
                        <td><input class="form-control" type="date" name="hari" required value="<?= $row['hari'] ?>"></td>
                    </tr>
                    
                    <tr>
                        <td>Hasil DL</td>
                        <td><input class="form-control" type="text" name="hasil_dl" required value="<?= $row['hasil_dl'] ?>"></td>
                    </tr>
                    
                    <tr>
                        <td>Foto</td>
                        <td><input class="form-control" type="file" name="foto[]" accept="image/*" multiple></td>
                    </tr>
                    
                    <tr>
                        <td></td>
                        <td>
                            <input class="btn btn-primary" type="submit" name="upload" value="Simpan">
                            <a href="./index.php" class="btn btn-light">Kembali</a>
                        </td>
                    </tr>

                    </table>

                    <div class="container mt-4">
                        <label class="form-label fw-bold text-info"><i class="fas fa-images me-1"></i> List Foto</label>
                        
                        <div class="row g-3">
                            <?php 
                            if (!empty($list_foto)) {
                                foreach ($list_foto as $f) { ?>
                                    <div class="col-md-2 col-6 text-center">
                                        <div class="border rounded p-1 shadow-sm position-relative bg-light">
                                            <!-- Foto -->
                                            <img src="uploads/<?= $f ?>" class="img-fluid rounded mb-2" style="aspect-ratio: 4/3; object-fit: cover; width: 100%;">
                                            
                                            <!-- Tombol Aksi -->
                                            <div class="d-flex justify-content-between px-1">
                                                <!-- Download (Gunakan atribut download) -->
                                                <a href="uploads/<?= $f ?>" download="<?= $f ?>" class="btn btn-sm btn-success py-0" title="Download">
                                                    <i class="bi bi-download">↓</i>
                                                </a>
                                                
                                                <!-- Hapus (Kirim nama file lewat URL) -->
                                                <a href="delete_foto.php?nama_file=<?= $f ?>&id=<?= $row['id'] ?>" 
                                                   onclick="return confirm('Hapus foto ini?')" 
                                                   class="btn btn-sm btn-danger py-0" title="Hapus">
                                                    <i class="bi bi-trash">X</i>
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                <?php } 
                            } ?>
                        </div>
                    </div>

                <?php } ?>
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