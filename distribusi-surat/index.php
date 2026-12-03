<?php



require_once '../layout/_top.php';
require_once '../helper/connection.php';

// 1. Ambil nilai filter Bulan dan Tahun dari URL (jika ada)
$filter_bulan = isset($_GET['bulan']) ? $_GET['bulan'] : '';
$filter_tahun = isset($_GET['tahun']) ? $_GET['tahun'] : '';

// 2. Susun query dasar
$query = "SELECT ds.*, u.nama FROM distribusisurat ds JOIN user u ON ds.user_id = u.username";

// 3. Tambahkan kondisi WHERE secara dinamis jika filter diisi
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

// Tambahkan pengurutan data agar data terbaru muncul di atas
$query .= " ORDER BY ds.tanggal DESC";

$result = mysqli_query($connection, $query);

// 4. Generate daftar tahun secara otomatis untuk opsi filter (dari 5 tahun lalu sampai tahun ini)
$tahun_sekarang = date('Y');
?>
<style>
    /* Mengunci agar section membentang minimal setinggi layar browser */
    .analytics-section {
        min-height: 100vh;
        display: flex;
        flex-direction: column;
        justify-content:间;
        background-color: #0f111a; /* Samakan dengan warna background dark project Anda jika berbeda */
        margin-bottom: 0 !important;
        padding-bottom: 50px;
    }
    .dashboard-container {
        flex: 1;
    }
    /* Memperbaiki tampilan tombol filter agar sejajar rapi */
    .filter-wrapper form {
        flex-wrap: wrap;
    }
</style>
<section class="analytics-section" id="analytics">
    <div class="dashboard-container">
        <br><br>
        
        <div class="metrics-grid" style="align-items: center; margin-bottom: 20px;">
            <div class="metric-content" style="grid-column: span 2;">  
                <h2 style="background: linear-gradient(135deg, #ffffff 0%, #00ffcc 100%); -webkit-background-clip: text; -webkit-text-fill-color: transparent; font-weight: 700; margin: 0;">
                    DISTRIBUSI SURAT
                </h2>
            </div>
            
            <div class="metric-item" style="padding: 15px; margin: 0;">
                <a href="https://docs.google.com/spreadsheets/d/10zbQa0_nv3ODFd0rYPA3EgkUFrIGpv-6xUVimmx0iIg/edit?gid=766574557#gid=766574557" style="text-decoration: none;">
                    <div class="metric-value" style="font-size: 18px; color: #00ffcc;">
                        <i class="fas fa-plus-circle fa-fw"></i> PEMBAGIAN WILAYAH DL
                    </div>
                </a>
            </div>   
            <div class="metric-item" style="padding: 15px; margin: 0;">
                <a href="./create.php" style="text-decoration: none;">
                    <div class="metric-value" style="font-size: 18px; color: #00ffcc;">
                        <i class="fas fa-plus-circle fa-fw"></i> TAMBAH DATA
                    </div>
                </a>
            </div>      
        </div>

        <div class="row">
            <div class="col-12">
                <div class="card" data-bs-theme="dark" style="background: rgba(255, 255, 255, 0.03); border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 20px; overflow: hidden;">
                    <div class="card-body p-4 bg-dark text-white">
                        
                        <div class="filter-wrapper mb-3 pb-3" style="border-bottom: 1px solid rgba(255, 254, 254, 0.05);">
                            <form method="GET" action="" class="d-flex align-items-center gap-2 m-0">
                                
                                <select name="bulan" class="form-select form-select-sm text-black border-secondary" style="background: rgb(255, 255, 255); width: 150px; font-size: 12px; height: 32px;">
                                    <option value="" class="text-white">-- Semua Bulan --</option>
                                    <?php
                                    $nama_bulan = [
                                        '01' => 'Januari', '02' => 'Februari', '03' => 'Maret', '04' => 'April',
                                        '05' => 'Mei', '06' => 'Juni', '07' => 'Juli', '08' => 'Agustus',
                                        '09' => 'September', '10' => 'Oktober', '11' => 'November', '12' => 'Desember'
                                    ];
                                    foreach ($nama_bulan as $key => $val) {
                                        $selected = ($filter_bulan == $key) ? 'selected' : '';
                                        echo "<option value='$key' $selected>$val</option>";
                                    }
                                    ?>
                                </select>
                                
                                <select name="tahun" class="form-select form-select-sm text-black border-secondary" style="background: rgb(255, 255, 255); width: 130px; font-size: 12px; height: 32px;">
                                    <option value="">-- Semua Tahun --</option>
                                    <?php
                                    for ($i = $tahun_sekarang; $i >= $tahun_sekarang - 5; $i--) {
                                        $selected = ($filter_tahun == $i) ? 'selected' : '';
                                        echo "<option value='$i' $selected>$i</option>";
                                    }
                                    ?>
                                </select>

                                <button type="submit" class="btn btn-sm btn-info fw-bold text-dark d-flex align-items-center gap-1" style="background: #00ccff; border: none; padding: 4px 14px; font-size: 12px; height: 32px;">
                                    <i class="fas fa-search"></i> Cari
                                </button>

                                <a href="export_excel.php?bulan=<?= $filter_bulan ?>&tahun=<?= $filter_tahun ?>" class="btn btn-sm btn-success fw-bold text-white d-flex align-items-center gap-1" style="padding: 4px 14px; font-size: 12px; height: 32px;">
                                    <i class="fas fa-file-excel"></i> Download Excel
                                </a>

                                <?php if ($filter_bulan != '' || $filter_tahun != '') : ?>
                                    <a href="index.php" class="btn btn-sm btn-outline-secondary d-flex align-items-center" style="padding: 4px 10px; font-size: 12px; height: 32px;">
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
                                        <th>Alamat</th>
                                        <th>Kecamatan</th>
                                        <th>Desa</th>
                                        <th>PKB</th>
                                        <th>Petugas</th>
                                        <th>Hari H</th>
                                        <th>Durasi</th>
                                        <th>Hasil DL</th>
                                        <th style="width: 120px; text-align: center;">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    $no_urut = 1;
                                    if (mysqli_num_rows($result) > 0) :
                                        while ($data = mysqli_fetch_array($result)) :
                                            $tanggal1 = new DateTime($data['tanggal']);
                                            $tanggal2 = new DateTime($data['hari']);
                                            $selisih = $tanggal1->diff($tanggal2);
                                    ?>
                                    <tr>
                                        <td><?= $no_urut ?></td>
                                        <td><?= date('d/m/Y', strtotime($data['tanggal'])) ?></td>
                                        <td><?= $data['nopol'] ?></td>
                                        <td><?= $data['alamat'] ?></td>
                                        <td><?= $data['kecamatan'] ?></td>
                                        <td><?= $data['desa'] ?></td>
                                        <td align="right" class="fw-bold text-info"><?= number_format($data['pkb'], 0, ',', '.') ?></td>
                                        <td><?= $data['nama'] ?></td>
                                        <td><?= date('d/m/Y', strtotime($data['hari'])) ?></td>
                                        <td>
                                            <span class="badge <?= $selisih->days > 7 ? 'bg-danger' : 'bg-success' ?>">
                                                <?= $selisih->days ?> Hari
                                            </span>
                                        </td>
                                        <td><?= $data['hasil_dl'] ?></td>
                                        <td align="center">
                                            <?php if (isset($_SESSION['login']['role']) && $_SESSION['login']['role'] == 'admin'){ ?>
                                                <div class="btn-group" role="group">
                                                    <a class="btn btn-sm btn-warning" href="edit.php?id=<?= $data['id'] ?>" title="Edit Data">
                                                        <i class="fas fa-edit"></i>
                                                    </a>
                                                    <a class="btn btn-sm btn-danger mb-md-0 mb-1" href="delete.php?id=<?= $data['id'] ?>" 
                                                       onclick="return confirm('Hapus data nopol <?= $data['nopol'] ?>?')" title="Hapus Data">
                                                        <i class="fas fa-trash"></i>
                                                    </a>
                                                </div>
                                            <?php } ?>
                                        </td>
                                    </tr>
                                    <?php
                                            $no_urut++;
                                        endwhile;
                                    else :
                                    ?>
                                    <tr>
                                        <td colspan="12" align="center" class="text-muted py-4">
                                            <i class="fas fa-folder-open fa-2x mb-2 d-block"></i>
                                            Tidak ada data distribusi surat pada bulan / tahun yang dipilih.
                                        </td>
                                    </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
    </div>
</section>

<?php
require_once '../layout/_bottom.php';
?>