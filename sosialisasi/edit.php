<?php
require_once '../layout/_top.php';
require_once '../helper/connection.php';
require_once 'media_helper.php';

// Folder foto dan video
$folder_foto = 'uploads/';

$is_superadmin = isset($_SESSION['login']['role']) && $_SESSION['login']['role'] == 'superadmin';

// Data hanya bisa diubah superadmin; role lain hanya melihat dan mengunduh
$dis = $is_superadmin ? '' : 'disabled';

function h($v) {
    return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
}

// Semua role boleh membuka data (data SOSIALISASI tidak dibatasi per user)
$id   = (int) ($_GET['id'] ?? 0);
$stmt = mysqli_prepare($connection, "SELECT * FROM sosialisasi WHERE id = ?");
mysqli_stmt_bind_param($stmt, 'i', $id);
mysqli_stmt_execute($stmt);
$row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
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
                <div class="metric-value">EDIT SOSIALISASI</div>
            </div>
        </div>

        <?php if (!$row) : ?>
            <div class="alert alert-danger">Data tidak ditemukan.</div>
            <a href="./index.php" class="btn btn-light">Kembali</a>
        <?php else :
            $list_foto = daftar_media($row['foto']);
        ?>

        <!-- Chart Cards -->
        <div class="charts-grid">
            <div class="chart-card">

        <div class="row">
        <div class="col-12">
        <div class="card" data-bs-theme="dark">
            <div class="card-body bg-dark text-white">
                <form id="formMedia" action="./update.php" method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                    <table cellpadding="8" class="w-100 form-ntp" style="border-collapse: separate; border-spacing: 0 12px;">

                    <tr>
                        <td style="width: 200px;">Kegiatan</td>
                        <td><input class="form-control" type="text" name="judul" maxlength="255" required <?= $dis ?> value="<?= h($row['judul']) ?>"></td>
                    </tr>

                    <tr>
                        <td>Tanggal</td>
                        <td><input class="form-control" type="date" name="tanggal" required <?= $dis ?> value="<?= h($row['tanggal']) ?>"></td>
                    </tr>

                    <tr>
                        <td>Catatan</td>
                        <td><textarea class="form-control" name="keterangan" rows="3" maxlength="255" style="height: auto;" <?= $dis ?>><?= h($row['keterangan']) ?></textarea></td>
                    </tr>

                    <?php if ($is_superadmin) : ?>
                    <tr>
                        <td>Tambah Foto / Video</td>
                        <td>
                            <input class="form-control" type="file" name="foto[]" accept="image/*,video/*" multiple>
                            <div class="text-white-50 mt-1" style="font-size: 12px;">
                                Foto: jpg, png, gif, webp (maks <?= MAKS_FOTO_MB ?>MB). Video: mp4, webm, mov, m4v (maks <?= MAKS_VIDEO_MB ?>MB).
                            </div>
                        </td>
                    </tr>
                    <?php endif; ?>

                    <tr>
                        <td></td>
                        <td>
                            <?php if ($is_superadmin) : ?>
                                <input class="btn btn-primary" type="submit" name="upload" value="Simpan">
                            <?php endif; ?>
                            <a href="./index.php" class="btn btn-light">Kembali</a>
                            <?php if (!$is_superadmin) : ?>
                                <div class="text-white-50 mt-2" style="font-size: 12px;">Data, foto, dan video hanya dapat diubah atau dihapus oleh superadmin. Anda dapat mengunduh file.</div>
                            <?php endif; ?>
                        </td>
                    </tr>

                    </table>
                    <div id="progressWrap" class="mt-3" style="display: none;">
                        <div class="progress" style="height: 22px;">
                            <div id="progressBar" class="progress-bar progress-bar-striped progress-bar-animated bg-info" style="width: 0%;">0%</div>
                        </div>
                        <div id="progressText" class="text-white-50 mt-1" style="font-size: 12px;"></div>
                    </div>
                </form>

                <div class="container mt-4">
                    <label class="form-label fw-bold text-info"><i class="fas fa-images me-1"></i> Foto dan Video</label>

                    <div class="row g-3">
                        <?php if (!empty($list_foto)) :
                            foreach ($list_foto as $f) :
                                $url   = $folder_foto . rawurlencode($f);
                                $jenis = jenis_dari_nama($f); ?>
                                <div class="col-md-3 col-6 text-center">
                                    <div class="border rounded p-1 shadow-sm position-relative bg-light">

                                        <?php if ($jenis === 'video') : ?>
                                            <!-- Video: dapat diputar langsung -->
                                            <video controls preload="metadata" playsinline src="<?= h($url) ?>"
                                                   class="rounded mb-2" style="width: 100%; aspect-ratio: 4/3; background: #000;"></video>
                                        <?php elseif ($jenis === 'foto') : ?>
                                            <!-- Foto (klik untuk memperbesar) -->
                                            <a href="<?= h($url) ?>" target="_blank" rel="noopener">
                                                <img src="<?= h($url) ?>" class="img-fluid rounded mb-2" style="aspect-ratio: 4/3; object-fit: cover; width: 100%;" alt="Foto">
                                            </a>
                                        <?php else : ?>
                                            <!-- File lain (data lama) -->
                                            <a href="<?= h($url) ?>" target="_blank" rel="noopener" class="d-flex align-items-center justify-content-center text-dark mb-2"
                                               style="aspect-ratio: 4/3; text-decoration: none; word-break: break-all; font-size: 12px; padding: 6px;">
                                                <span><i class="fas fa-file fa-2x d-block mb-1"></i><?= h($f) ?></span>
                                            </a>
                                        <?php endif; ?>

                                        <!-- Tombol aksi -->
                                        <div class="d-flex justify-content-between px-1">
                                            <a href="<?= h($url) ?>" download="<?= h($f) ?>" class="btn btn-sm btn-success py-0" title="Download">
                                                <i class="bi bi-download">↓</i>
                                            </a>

                                            <?php if ($is_superadmin) : ?>
                                            <a href="delete_foto.php?nama_file=<?= h(rawurlencode($f)) ?>&id=<?= (int) $row['id'] ?>"
                                               onclick="return confirm('Hapus file ini?')"
                                               class="btn btn-sm btn-danger py-0" title="Hapus">
                                                <i class="bi bi-trash">X</i>
                                            </a>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach;
                        else : ?>
                            <div class="col-12 text-white-50">Belum ada foto atau video.</div>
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
<script>
// Upload dengan progress bar (penting untuk video berukuran besar)
(function () {
    var form = document.getElementById('formMedia');
    if (!form || !window.FormData || !window.XMLHttpRequest) return;
    var wrap  = document.getElementById('progressWrap');
    var bar   = document.getElementById('progressBar');
    var teks  = document.getElementById('progressText');
    var tombol = form.querySelector('input[type="submit"]');
    if (!tombol) return;

    function gagal(pesan) {
        teks.style.color = '#ff8e82';
        teks.textContent = pesan;
        bar.classList.remove('progress-bar-animated');
        tombol.disabled = false;
    }

    form.addEventListener('submit', function (e) {
        var file = form.querySelector('input[type="file"]');
        if (!file || !file.files.length) return; // tanpa file: kirim biasa
        e.preventDefault();

        var xhr = new XMLHttpRequest();
        xhr.open('POST', form.getAttribute('action'));
        xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');

        wrap.style.display = 'block';
        teks.style.color = '';
        teks.textContent = 'Mengunggah...';
        bar.style.width = '0%';
        bar.textContent = '0%';
        bar.classList.add('progress-bar-animated');
        tombol.disabled = true;

        xhr.upload.onprogress = function (ev) {
            if (!ev.lengthComputable) return;
            var p = Math.round(ev.loaded / ev.total * 100);
            bar.style.width = p + '%';
            bar.textContent = p + '%';
            teks.textContent = (ev.loaded / 1048576).toFixed(1) + ' MB dari ' + (ev.total / 1048576).toFixed(1) + ' MB' + (p >= 100 ? ' (menyimpan...)' : '');
        };
        xhr.onload = function () {
            var r = null;
            try { r = JSON.parse(xhr.responseText); } catch (x) {}
            if (r && r.ok) { window.location.href = r.redirect; }
            else if (r) { gagal(r.message || 'Upload gagal'); }
            else { gagal('Upload gagal (kode ' + xhr.status + '). Ukuran file mungkin melebihi batas server.'); }
        };
        xhr.onerror = function () { gagal('Koneksi terputus saat upload. Silakan coba lagi.'); };
        xhr.send(new FormData(form));
    });
})();
</script>
