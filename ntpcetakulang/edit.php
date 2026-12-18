<?php
require_once '../layout/_top.php';
require_once '../helper/connection.php';

// Folder foto. Samakan dengan folder yang dipakai halaman tindak lanjut.
$folder_foto = 'uploads/';

$is_superadmin       = isset($_SESSION['login']['role']) && $_SESSION['login']['role'] == 'superadmin';

// Kolom data upload hanya bisa diedit oleh superadmin; user lain hanya melihat
$dis = $is_superadmin ? '' : 'disabled';
$username_login = $_SESSION['login']['username'] ?? '';

function h($v) {
    return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
}

// Ubah isi kolom foto (JSON / satu nama file) menjadi array nama file
function daftar_foto($raw) {
    $raw = trim((string) $raw);
    if ($raw === '') return [];
    $arr = json_decode($raw, true);
    if (is_array($arr)) {
        return array_values(array_filter(array_map(function ($f) { return basename((string) $f); }, $arr)));
    }
    return [basename($raw)];
}

// Tampilkan angka tanpa nol di belakang koma (3071900.00 -> 3071900)
function angka_polos($v) {
    return rtrim(rtrim(number_format((float) $v, 2, '.', ''), '0'), '.');
}

function tanggal_id($v) {
    return (!empty($v) && $v != '0000-00-00') ? date('d/m/Y', strtotime($v)) : '';
}

// Ambil data: superadmin bisa membuka semua data, user hanya datanya sendiri
$id  = (int) ($_GET['id'] ?? 0);
$sql = "SELECT ds.*, u.nama AS nama_petugas, e.nama AS nama_ekspedisi
        FROM ntpcetakulang ds
        LEFT JOIN user u ON ds.user_id = u.username
        LEFT JOIN user e ON ds.ekspedisi_id = e.username
        WHERE ds.id = ?" . ($is_superadmin ? "" : " AND ds.user_id = ?");
$stmt = mysqli_prepare($connection, $sql);
if ($is_superadmin) {
    mysqli_stmt_bind_param($stmt, 'i', $id);
} else {
    mysqli_stmt_bind_param($stmt, 'is', $id, $username_login);
}
mysqli_stmt_execute($stmt);
$row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

// Daftar petugas untuk pilihan superadmin
$daftar_user = [];
$daftar_ekspedisi = [];
if ($is_superadmin) {
    $res_user = mysqli_query($connection, "SELECT username, nama FROM user ORDER BY nama");
    while ($u = mysqli_fetch_assoc($res_user)) {
        $daftar_user[] = $u;
    }
    $res_eks = mysqli_query($connection, "SELECT username, nama FROM user WHERE role = 'ekspedisi' ORDER BY nama");
    while ($u = mysqli_fetch_assoc($res_eks)) {
        $daftar_ekspedisi[] = $u;
    }
}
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
        <div class="metrics-grid">
            <div class="metric-item">
                <div class="metric-value">EDIT NTP CETAK ULANG</div>
            </div>
        </div>

        <?php if (!$row) : ?>
            <div class="alert alert-danger">Data tidak ditemukan atau Anda tidak berhak mengaksesnya.</div>
            <a href="./index.php" class="btn btn-light">Kembali</a>
        <?php else :
            $list_foto = daftar_foto($row['foto']);
            $ada_gps   = ($row['latitude'] !== null && $row['latitude'] !== '' && $row['longitude'] !== null && $row['longitude'] !== '');
        ?>

        <div class="charts-grid">
            <div class="chart-card">

        <div class="row">
        <div class="col-12">
        <div class="card" data-bs-theme="dark">
            <div class="card-body bg-dark text-white">
                <form action="./update.php" method="POST">
                    <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                    <table cellpadding="8" class="w-100 form-ntp" style="border-collapse: separate; border-spacing: 0 12px;">

                    <tr>
                        <td style="width: 200px;">Tanggal</td>
                        <td><input class="form-control" type="date" name="tanggal" required <?= $dis ?> value="<?= h($row['tanggal']) ?>"></td>
                    </tr>

                    <tr>
                        <td>Nopol</td>
                        <td><input class="form-control" type="text" name="nopol" required <?= $dis ?> value="<?= h($row['nopol']) ?>"></td>
                    </tr>

                    <tr>
                        <td>Nama</td>
                        <td><input class="form-control" type="text" name="nama" <?= $dis ?> value="<?= h($row['nama']) ?>"></td>
                    </tr>

                    <tr>
                        <td>Alamat</td>
                        <td><input class="form-control" type="text" name="alamat" required <?= $dis ?> value="<?= h($row['alamat']) ?>"></td>
                    </tr>

                    <tr>
                        <td>Kecamatan</td>
                        <td><input class="form-control" type="text" name="kecamatan" required <?= $dis ?> value="<?= h($row['kecamatan']) ?>"></td>
                    </tr>

                    <tr>
                        <td>Desa</td>
                        <td><input class="form-control" type="text" name="desa" required <?= $dis ?> value="<?= h($row['desa']) ?>"></td>
                    </tr>

                    <tr>
                        <td>PKB</td>
                        <td><input class="form-control" type="number" step="any" name="pkb" required <?= $dis ?> value="<?= h(angka_polos($row['pkb'])) ?>"></td>
                    </tr>

                    <tr>
                        <td>Petugas</td>
                        <td>
                            <?php if ($is_superadmin) : ?>
                                <select class="form-control" name="user_id" required>
                                    <?php foreach ($daftar_user as $u) : ?>
                                        <option value="<?= h($u['username']) ?>" <?= $u['username'] === $row['user_id'] ? 'selected' : '' ?>>
                                            <?= h($u['nama']) ?> (<?= h($u['username']) ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            <?php else : ?>
                                <input class="form-control" type="text" readonly value="<?= h($row['nama_petugas']) ?>">
                            <?php endif; ?>
                        </td>
                    </tr>

                    <tr>
                        <td>Ekspedisi</td>
                        <td>
                            <?php if ($is_superadmin) : ?>
                                <select class="form-control" name="ekspedisi_id">
                                    <option value="">(belum ditentukan)</option>
                                    <?php foreach ($daftar_ekspedisi as $u) : ?>
                                        <option value="<?= h($u['username']) ?>" <?= $u['username'] === $row['ekspedisi_id'] ? 'selected' : '' ?>>
                                            <?= h($u['nama']) ?> (<?= h($u['username']) ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            <?php else : ?>
                                <input class="form-control" type="text" readonly value="<?= h($row['nama_ekspedisi']) ?>" placeholder="Belum ditentukan">
                            <?php endif; ?>
                        </td>
                    </tr>

                    <!-- Hasil tindak lanjut pihak lain: hanya untuk dilihat / monitoring -->
                    <tr>
                        <td colspan="2">
                            <div class="fw-bold text-info" style="border-top: 1px solid rgba(255,255,255,0.1); padding-top: 14px;">
                                <i class="fas fa-clipboard-check me-1"></i> Hasil Tindak Lanjut
                                <span class="text-white-50" style="font-weight: normal; font-size: 12px;"></span>
                            </div>
                        </td>
                    </tr>

                    <tr>
                        <td>Status</td>
                        <td><input class="form-control" type="text" readonly value="<?= h($row['status']) ?>" placeholder="Belum ada status"></td>
                    </tr>

                    <tr>
                        <td>No HP</td>
                        <td><input class="form-control" type="text" readonly value="<?= h($row['no_hp']) ?>" placeholder="-"></td>
                    </tr>

                    <tr>
                        <td>Tanggal DL</td>
                        <td><input class="form-control" type="text" readonly value="<?= h(tanggal_id($row['tanggal_dl'])) ?>" placeholder="-"></td>
                    </tr>

                    <tr>
                        <td>Lokasi GPS</td>
                        <td>
                            <?php if ($ada_gps) :
                                $lat = number_format((float) $row['latitude'], 7, '.', '');
                                $lng = number_format((float) $row['longitude'], 7, '.', '');
                            ?>
                                <input class="form-control mb-2" type="text" readonly
                                       value="<?= h($lat) ?>, <?= h($lng) ?><?= ($row['akurasi_gps'] !== null && $row['akurasi_gps'] !== '') ? ' (akurasi ± ' . (int) $row['akurasi_gps'] . ' m)' : '' ?>">
                                <a class="btn btn-sm btn-info text-dark fw-bold" target="_blank" rel="noopener"
                                   href="https://www.google.com/maps?q=<?= h($lat) ?>,<?= h($lng) ?>">
                                    <i class="fas fa-map-marker-alt"></i> Buka di Google Maps
                                </a>
                            <?php else : ?>
                                <input class="form-control" type="text" readonly value="" placeholder="Belum ada data lokasi">
                            <?php endif; ?>
                        </td>
                    </tr>

                    <tr>
                        <td></td>
                        <td>
                            <?php if ($is_superadmin) : ?>
                                <input class="btn btn-primary" type="submit" name="upload" value="Simpan">
                            <?php endif; ?>
                            <a href="./index.php" class="btn btn-light">Kembali</a>
                            <?php if (!$is_superadmin) : ?>
                                <div class="text-white-50 mt-2" style="font-size: 12px;">Data hanya dapat diubah oleh superadmin.</div>
                            <?php endif; ?>
                        </td>
                    </tr>

                    </table>
                </form>

                <div class="container mt-4">
                    <label class="form-label fw-bold text-info"><i class="fas fa-images me-1"></i> List Foto</label>

                    <div class="row g-3">
                        <?php if (!empty($list_foto)) :
                            foreach ($list_foto as $f) :
                                $url = $folder_foto . rawurlencode($f); ?>
                                <div class="col-md-2 col-6 text-center">
                                    <div class="border rounded p-1 shadow-sm position-relative bg-light">
                                        <!-- Foto (klik untuk memperbesar) -->
                                        <a href="<?= h($url) ?>" target="_blank" rel="noopener">
                                            <img src="<?= h($url) ?>" class="img-fluid rounded mb-2" style="aspect-ratio: 4/3; object-fit: cover; width: 100%;" alt="Foto">
                                        </a>

                                        <!-- Tombol aksi -->
                                        <div class="d-flex justify-content-between px-1">
                                            <a href="<?= h($url) ?>" download="<?= h($f) ?>" class="btn btn-sm btn-success py-0" title="Download">
                                                <i class="bi bi-download">↓</i>
                                            </a>

                                            <?php if ($is_superadmin) : ?>
                                            <a href="delete_foto.php?nama_file=<?= h(rawurlencode($f)) ?>&id=<?= (int) $row['id'] ?>"
                                               onclick="return confirm('Hapus foto ini?')"
                                               class="btn btn-sm btn-danger py-0" title="Hapus">
                                                <i class="bi bi-trash">X</i>
                                            </a>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach;
                        else : ?>
                            <div class="col-12 text-white-50">Belum ada foto.</div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        </div>
        </div>

            </div>
        </div>

        <?php endif; ?>
    </div>
    <br>
    <br>
    <br>
</section>

<?php
require_once '../layout/_bottom.php';
?>
